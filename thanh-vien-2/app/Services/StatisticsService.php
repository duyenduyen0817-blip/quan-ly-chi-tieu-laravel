<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Toàn bộ truy vấn thống kê. Luôn lọc theo user_id và chỉ tính giao dịch
 * 'income' / 'expense' (bỏ qua 'transfer' - chuyển tiền nội bộ).
 */
class StatisticsService
{
    /** @return array{0: Carbon, 1: Carbon} */
    public function resolveRange(?string $period, ?string $from = null, ?string $to = null): array
    {
        $now = now();

        return match ($period) {
            'day'    => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'week'   => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'year'   => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'custom' => [
                Carbon::parse($from ?: $now->copy()->startOfMonth())->startOfDay(),
                Carbon::parse($to ?: $now)->endOfDay(),
            ],
            default  => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()], // month
        };
    }

    private function base(int $userId, Carbon $from, Carbon $to)
    {
        return DB::table('transactions')
            ->where('transactions.user_id', $userId)
            ->whereIn('transactions.type', ['income', 'expense'])
            ->whereBetween('transactions.transaction_date', [$from->toDateString(), $to->toDateString()]);
    }

    public function summary(int $userId, Carbon $from, Carbon $to): array
    {
        $totals = $this->base($userId, $from, $to)
            ->selectRaw("COALESCE(SUM(CASE WHEN transactions.type='income'  THEN transactions.amount END),0) AS income")
            ->selectRaw("COALESCE(SUM(CASE WHEN transactions.type='expense' THEN transactions.amount END),0) AS expense")
            ->first();

        $biggest = $this->base($userId, $from, $to)
            ->where('transactions.type', 'expense')
            ->orderByDesc('transactions.amount')
            ->first(['transactions.amount', 'transactions.note', 'transactions.transaction_date']);

        $topCategory = $this->base($userId, $from, $to)
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.type', 'expense')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc(DB::raw('SUM(transactions.amount)'))
            ->first(['categories.name', DB::raw('SUM(transactions.amount) AS total')]);

        return [
            'income'        => (float) $totals->income,
            'expense'       => (float) $totals->expense,
            'net'           => (float) $totals->income - (float) $totals->expense,
            'wallet_total'  => (float) Wallet::where('user_id', $userId)->sum('balance'),
            'biggest'       => $biggest,
            'top_category'  => $topCategory,
        ];
    }

    /** So sánh tháng hiện tại với tháng trước. */
    public function compareWithPreviousMonth(int $userId): array
    {
        $cur  = $this->summary($userId, now()->startOfMonth(), now()->endOfMonth());
        $prevStart = now()->subMonthNoOverflow()->startOfMonth();
        $prev = $this->summary($userId, $prevStart, $prevStart->copy()->endOfMonth());

        return [
            'current'        => $cur,
            'previous'       => $prev,
            'income_change'  => $this->percentChange($prev['income'], $cur['income']),
            'expense_change' => $this->percentChange($prev['expense'], $cur['expense']),
        ];
    }

    /** % thay đổi; null nếu kỳ trước = 0 (không có cơ sở so sánh). */
    public function percentChange(float $old, float $new): ?float
    {
        if ($old == 0.0) {
            return $new == 0.0 ? 0.0 : null;
        }
        return round((($new - $old) / $old) * 100, 1);
    }

    public function categoryBreakdown(int $userId, Carbon $from, Carbon $to)
    {
        return $this->base($userId, $from, $to)
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.type', 'expense')
            ->groupBy('categories.id', 'categories.name', 'categories.color')
            ->orderByDesc(DB::raw('SUM(transactions.amount)'))
            ->get(['categories.name', 'categories.color', DB::raw('SUM(transactions.amount) AS total')]);
    }

    /** Thu / chi theo từng tháng của một năm (đủ 12 tháng, tháng trống = 0). */
    public function monthlySeries(int $userId, int $year): array
    {
        $rows = DB::table('transactions')
            ->where('user_id', $userId)
            ->whereIn('type', ['income', 'expense'])
            ->whereYear('transaction_date', $year)
            ->selectRaw('MONTH(transaction_date) AS m')
            ->selectRaw("SUM(CASE WHEN type='income'  THEN amount ELSE 0 END) AS income")
            ->selectRaw("SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS expense")
            ->groupBy('m')->get()->keyBy('m');

        $income = $expense = [];
        for ($m = 1; $m <= 12; $m++) {
            $income[]  = (float) ($rows[$m]->income  ?? 0);
            $expense[] = (float) ($rows[$m]->expense ?? 0);
        }
        return ['income' => $income, 'expense' => $expense];
    }

    /** Chi tiêu theo từng ngày trong khoảng (đủ mọi ngày, ngày trống = 0). */
    public function dailyExpense(int $userId, Carbon $from, Carbon $to): array
    {
        $rows = $this->base($userId, $from, $to)
            ->where('transactions.type', 'expense')
            ->selectRaw('transactions.transaction_date AS d, SUM(transactions.amount) AS total')
            ->groupBy('d')->pluck('total', 'd');

        $labels = $values = [];
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            $labels[] = $d->format('d/m');
            $values[] = (float) ($rows[$d->toDateString()] ?? 0);
        }
        return ['labels' => $labels, 'values' => $values];
    }

    /** Tiến độ ngân sách của một tháng: đã chi, còn lại, %, trạng thái. */
    public function budgetProgress(int $userId, int $month, int $year)
    {
        $spent = DB::table('transactions')
            ->where('user_id', $userId)
            ->where('type', 'expense')              // loại trừ 'transfer'
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->groupBy('category_id')
            ->selectRaw('category_id, SUM(amount) AS total')
            ->pluck('total', 'category_id');

        return Budget::with('category')
            ->where('user_id', $userId)
            ->where('month', $month)->where('year', $year)
            ->get()
            ->map(function (Budget $b) use ($spent) {
                $used    = (float) ($spent[$b->category_id] ?? 0);
                $limit   = (float) $b->amount;
                $percent = $limit > 0 ? round($used / $limit * 100, 1) : 0;
                [$status, $label, $color] = match (true) {
                    $percent >= 100 => ['over',    'Đã vượt mức',  'danger'],
                    $percent >= 80  => ['warning', 'Sắp vượt mức', 'warning'],
                    default         => ['safe',    'An toàn',      'success'],
                };

                return (object) [
                    'budget'    => $b,
                    'spent'     => $used,
                    'remaining' => $limit - $used,
                    'percent'   => $percent,
                    'status'    => $status,
                    'label'     => $label,
                    'color'     => $color,
                ];
            });
    }
}
