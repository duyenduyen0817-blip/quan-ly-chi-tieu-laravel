<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BudgetController extends Controller
{
    private const DEFAULT_CATEGORIES = [
        'Ăn uống', 'Đi lại', 'Nhà ở', 'Hóa đơn', 'Mua sắm',
        'Học tập', 'Sức khỏe', 'Giải trí', 'Khác',
    ];

    private function parseMonth(?string $value): Carbon
    {
        if ($value && preg_match('/^\d{4}-\d{2}$/', $value)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $value . '-01')->startOfMonth();
            } catch (\Throwable $e) {
                // dùng tháng hiện tại
            }
        }

        return now('Asia/Ho_Chi_Minh')->startOfMonth();
    }

    /**
     * Tự tạo danh mục chi tiêu mặc định (nếu chưa có) rồi trả về danh sách.
     */
    private function loadCategories(int $userId)
    {
        $hasType = Schema::hasColumn('categories', 'type');

        foreach (self::DEFAULT_CATEGORIES as $name) {
            $exists = Category::query()
                ->where('user_id', $userId)
                ->where('name', $name)
                ->exists();

            if (!$exists) {
                $payload = ['user_id' => $userId, 'name' => $name];
                if ($hasType) {
                    $payload['type'] = 'expense';
                }

                (new Category())->forceFill($payload)->save();
            }
        }

        return Category::query()
            ->where('user_id', $userId)
            ->when($hasType, fn ($q) => $q->where('type', 'expense'))
            ->orderBy('id')
            ->get(['id', 'name']);
    }

    public function index(Request $request): View
    {
        $month = $this->parseMonth($request->query('month'));
        $userId = $request->user()->id;

        $categories = $this->loadCategories($userId);
        $items = Budget::progress($userId, $month->format('Y-m'));

        return view('budgets.index', [
            'month'       => $month,
            'prevMonth'   => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth'   => $month->copy()->addMonth()->format('Y-m'),
            'items'       => $items,
            'categories'  => $categories,
            'totalBudget' => collect($items)->sum('amount'),
            'totalSpent'  => collect($items)->sum('spent'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month'       => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'amount'      => ['required', 'integer', 'min:1'],
        ]);

        Budget::updateOrCreate(
            [
                'user_id'     => $request->user()->id,
                'category_id' => $data['category_id'] ?? null,
                'month'       => $data['month'],
            ],
            ['amount' => (int) $data['amount']]
        );

        return redirect()
            ->route('budgets.index', ['month' => $data['month']])
            ->with('status', 'Đã lưu ngân sách.');
    }

    public function destroy(Request $request, Budget $budget): RedirectResponse
    {
        abort_unless($budget->user_id === $request->user()->id, 404);

        $month = $budget->month;
        $budget->delete();

        return redirect()
            ->route('budgets.index', ['month' => $month])
            ->with('status', 'Đã xóa ngân sách.');
    }
}