<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Services\StatisticsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BudgetController extends Controller
{
    public function __construct(private StatisticsService $stats) {}

    public function index(Request $request)
    {
        [$month, $year] = $this->resolveMonthYear($request);
        $userId = auth()->id();

        $categories = $this->expenseCategories();
        $items      = $this->stats->budgetProgress($userId, $month, $year);

        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end   = $start->copy()->endOfMonth();
        $totalMonthSpent = $this->stats->summary($userId, $start, $end)['expense'];

        return view('budgets.index', compact('items', 'categories', 'month', 'year', 'totalMonthSpent'));
    }

    public function create()
    {
        return view('budgets.form', [
            'budget'     => new Budget(['month' => now()->month, 'year' => now()->year]),
            'categories' => $this->expenseCategories(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $userId = auth()->id();
        $categoryId = $data['category_id'] ?? null;

        // Tránh updateOrCreate sinh dòng trùng khi category_id là NULL trên MySQL/MariaDB
        $query = Budget::where('user_id', $userId)
            ->where('month', $data['month'])
            ->where('year', $data['year']);

        if ($categoryId === null) {
            $query->whereNull('category_id');
        } else {
            $query->where('category_id', $categoryId);
        }

        $budget = $query->first();

        if ($budget) {
            $budget->update(['amount' => $data['amount']]);
        } else {
            Budget::create([
                'user_id'     => $userId,
                'category_id' => $categoryId,
                'month'       => $data['month'],
                'year'        => $data['year'],
                'amount'      => $data['amount'],
            ]);
        }

        return redirect()->route('budgets.index', ['month' => $data['month'], 'year' => $data['year']])
            ->with('success', 'Đã lưu ngân sách.');
    }

    public function edit(Budget $budget)
    {
        $this->authorizeOwner($budget);

        return view('budgets.form', [
            'budget'     => $budget,
            'categories' => $this->expenseCategories(),
        ]);
    }

    public function update(Request $request, Budget $budget)
    {
        $this->authorizeOwner($budget);

        $data = $this->validated($request, $budget);
        $categoryId = $data['category_id'] ?? null;

        $conflict = Budget::where('user_id', $budget->user_id)
            ->where('id', '!=', $budget->id)
            ->where('month', $data['month'])
            ->where('year', $data['year'])
            ->when(
                $categoryId === null,
                fn ($q) => $q->whereNull('category_id'),
                fn ($q) => $q->where('category_id', $categoryId)
            )
            ->first();

        if ($conflict) {
            $conflict->update(['amount' => $data['amount']]);
            $budget->delete();

            return redirect()->route('budgets.index', ['month' => $data['month'], 'year' => $data['year']])
                ->with('success', 'Đã gộp và cập nhật ngân sách.');
        }

        $budget->update([
            'category_id' => $categoryId,
            'amount'      => $data['amount'],
            'month'       => $data['month'],
            'year'        => $data['year'],
        ]);

        return redirect()->route('budgets.index', ['month' => $budget->month, 'year' => $budget->year])
            ->with('success', 'Đã cập nhật ngân sách.');
    }

    public function destroy(Budget $budget)
    {
        $this->authorizeOwner($budget);
        $budget->delete();

        return back()->with('success', 'Đã xóa ngân sách.');
    }

    private function resolveMonthYear(Request $request): array
    {
        $monthParam = $request->input('month');

        if (is_string($monthParam) && preg_match('/^(\d{4})-(\d{1,2})$/', $monthParam, $matches)) {
            $year  = (int) $matches[1];
            $month = (int) $matches[2];
        } else {
            $month = (int) ($monthParam ?: now()->month);
            $year  = (int) $request->input('year', now()->year);
        }

        $month = max(1, min(12, $month));
        $year  = max(2000, min(2100, $year));

        return [$month, $year];
    }

    private function validated(Request $request, ?Budget $budget = null): array
    {
        $userId = auth()->id();

        if ($request->input('category_id') === '') {
            $request->merge(['category_id' => null]);
        }

        return $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where(fn ($q) => $q
                    ->where('user_id', $userId)
                    ->where('type', 'expense')),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'month'  => ['required', 'integer', 'between:1,12'],
            'year'   => ['required', 'integer', 'between:2000,2100'],
        ]);
    }

    private function expenseCategories()
    {
        return Category::where('user_id', auth()->id())
            ->where('type', 'expense')
            ->orderBy('name')
            ->get();
    }

    private function authorizeOwner(Budget $budget): void
    {
        abort_unless($budget->user_id === auth()->id(), 403);
    }
}
