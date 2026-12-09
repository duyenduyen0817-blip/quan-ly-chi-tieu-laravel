<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Support\SimpleXlsx;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /** Query gốc: chỉ lấy giao dịch của user đang đăng nhập (nếu bảng có cột user_id). */
    private function baseQuery()
    {
        $query = Transaction::query();

        if (Schema::hasColumn('transactions', 'user_id')) {
            $query->where('user_id', auth()->id());
        }

        return $query;
    }

    private function parseMonth(Request $request): Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d', ($request->query('month') ?: now()->format('Y-m')) . '-01')->startOfMonth();
        } catch (\Throwable $e) {
            return now()->startOfMonth();
        }
    }

    public function index(Request $request)
    {
        // Tự tạo các giao dịch định kỳ đã đến hạn của người dùng
        RecurringTransaction::runDue(auth()->id());

        $month = $this->parseMonth($request);
        $range = (int) $request->query('range', 6);
        $range = in_array($range, [6, 12], true) ? $range : 6;

        $start = $month->copy()->startOfMonth()->toDateString();
        $end   = $month->copy()->endOfMonth()->toDateString();

        // Thu / Chi / Chênh lệch của tháng đang chọn
        $monthQuery   = $this->baseQuery()->whereBetween('transaction_date', [$start, $end]);
        $totalIncome  = (clone $monthQuery)->where('type', 'income')->sum('amount');
        $totalExpense = (clone $monthQuery)->where('type', 'expense')->sum('amount');

        // Danh sách giao dịch trong tháng
        $transactions = (clone $monthQuery)
            ->latest('transaction_date')->latest('id')->take(50)->get();

        // Chi tiêu theo danh mục của tháng
        $categoryData = [];
        if (Schema::hasColumn('transactions', 'category_id')) {
            $rows = (clone $monthQuery)
                ->where('type', 'expense')
                ->selectRaw('category_id, SUM(amount) as total')
                ->groupBy('category_id')
                ->orderByDesc('total')
                ->get();

            $names = [];
            if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'name')) {
                $names = DB::table('categories')
                    ->whereIn('id', $rows->pluck('category_id')->filter()->all())
                    ->pluck('name', 'id')
                    ->all();
            }

            foreach ($rows as $row) {
                $label = $row->category_id
                    ? ($names[$row->category_id] ?? 'Danh mục #' . $row->category_id)
                    : 'Chưa phân loại';
                $categoryData[] = ['label' => $label, 'total' => (float) $row->total];
            }
        }

        // Báo cáo Thu - Chi theo 6 / 12 tháng gần nhất (tính đến tháng đang chọn)
        $chart = ['labels' => [], 'income' => [], 'expense' => []];
        for ($i = $range - 1; $i >= 0; $i--) {
            $m = $month->copy()->subMonths($i);
            $row = $this->baseQuery()
                ->whereBetween('transaction_date', [$m->copy()->startOfMonth()->toDateString(), $m->copy()->endOfMonth()->toDateString()])
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
                             COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense")
                ->first();

            $chart['labels'][]  = $m->format('m/Y');
            $chart['income'][]  = (float) ($row->income ?? 0);
            $chart['expense'][] = (float) ($row->expense ?? 0);
        }

        return view('dashboard', [
            'month'        => $month,
            'prevMonth'    => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth'    => $month->copy()->addMonth()->format('Y-m'),
            'range'        => $range,
            'totalIncome'  => $totalIncome,
            'totalExpense' => $totalExpense,
            'transactions' => $transactions,
            'categoryData' => $categoryData,
            'chart'        => $chart,
            'budgets'      => Budget::progress(auth()->id(), $month->format('Y-m')),
        ]);
    }

    /** Xuất file Excel (.xlsx) giao dịch của tháng đang chọn. */
    public function exportXlsx(Request $request)
    {
        $month = $this->parseMonth($request);
        $start = $month->copy()->startOfMonth()->toDateString();
        $end   = $month->copy()->endOfMonth()->toDateString();

        $rows = $this->baseQuery()
            ->whereBetween('transaction_date', [$start, $end])
            ->orderBy('transaction_date')
            ->get();

        $data = [['Ngày', 'Loại', 'Số tiền', 'Ghi chú', 'Ví (ID)', 'Danh mục (ID)']];
        $income = 0;
        $expense = 0;

        foreach ($rows as $t) {
            $isIncome = $t->type === 'income';
            $isIncome ? $income += (int) $t->amount : $expense += (int) $t->amount;

            $data[] = [
                Carbon::parse($t->transaction_date)->format('d/m/Y'),
                $isIncome ? 'Thu nhập' : 'Chi tiêu',
                (int) $t->amount,
                (string) $t->note,
                $t->wallet_id ? (int) $t->wallet_id : null,
                $t->category_id ? (int) $t->category_id : null,
            ];
        }

        $summary = [
            ['Chỉ tiêu', 'Giá trị (₫)'],
            ['Tháng', $month->format('m/Y')],
            ['Tổng thu', $income],
            ['Tổng chi', $expense],
            ['Chênh lệch', $income - $expense],
        ];

        return SimpleXlsx::download('giao-dich-' . $month->format('Y-m') . '.xlsx', [
            ['name' => 'Giao dịch', 'rows' => $data],
            ['name' => 'Tổng hợp', 'rows' => $summary],
        ]);
    }

    /** Xuất CSV giao dịch của tháng đang chọn (mở được bằng Excel). */
    public function export(Request $request)
    {
        $month = $this->parseMonth($request);
        $start = $month->copy()->startOfMonth()->toDateString();
        $end   = $month->copy()->endOfMonth()->toDateString();

        $rows = $this->baseQuery()
            ->whereBetween('transaction_date', [$start, $end])
            ->orderBy('transaction_date')
            ->get();

        $filename = 'giao-dich-' . $month->format('Y-m') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM để Excel hiển thị đúng tiếng Việt
            fputcsv($out, ['Ngày', 'Loại', 'Số tiền', 'Ghi chú', 'Ví (ID)', 'Danh mục (ID)']);

            foreach ($rows as $t) {
                fputcsv($out, [
                    Carbon::parse($t->transaction_date)->format('d/m/Y'),
                    $t->type === 'income' ? 'Thu nhập' : 'Chi tiêu',
                    $t->amount,
                    $t->note,
                    $t->wallet_id,
                    $t->category_id,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
