<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Services\StatisticsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BudgetController extends Controller
{
    public function __construct(private StatisticsService $stats) {}

    public function index(Request $request)
    {
        $month = (int) $request->input('month', now()->month);
        $year  = (int) $request->input('year', now()->year);

        $items = $this->stats->budgetProgress(auth()->id(), $month, $year);

        return view('budgets.index', compact('items', 'month', 'year'));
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
        Budget::create($data + ['user_id' => auth()->id()]);

        return redirect()->route('budgets.index', ['month' => $data['month'], 'year' => $data['year']])
            ->with('success', 'Đã thêm ngân sách.');
    }

    public function edit(Budget $budget)
    {
        $this->authorizeOwner($budget);
        return view('budgets.form', ['budget' => $budget, 'categories' => $this->expenseCategories()]);
    }

    public function update(Request $request, Budget $budget)
    {
        $this->authorizeOwner($budget);
        $budget->update($this->validated($request, $budget));

        return redirect()->route('budgets.index', ['month' => $budget->month, 'year' => $budget->year])
            ->with('success', 'Đã cập nhật ngân sách.');
    }

    public function destroy(Budget $budget)
    {
        $this->authorizeOwner($budget);
        $budget->delete();

        return back()->with('success', 'Đã xóa ngân sách.');
    }

    private function validated(Request $request, ?Budget $budget = null): array
    {
        $userId = auth()->id();

        return $request->validate([
            // danh mục phải thuộc user hiện tại, là danh mục chi và chưa có ngân sách trong tháng đó
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn ($q) => $q->where('user_id', $userId)->where('type', 'expense')),
                Rule::unique('budgets')->ignore($budget?->id)->where(fn ($q) => $q
                    ->where('user_id', $userId)
                    ->where('month', $request->input('month'))
                    ->where('year', $request->input('year'))),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'month'  => ['required', 'integer', 'between:1,12'],
            'year'   => ['required', 'integer', 'between:2000,2100'],
        ], [
            'category_id.unique' => 'Danh mục này đã có ngân sách trong tháng đã chọn.',
        ]);
    }

    private function expenseCategories()
    {
        return Category::where('user_id', auth()->id())->where('type', 'expense')->orderBy('name')->get();
    }

    private function authorizeOwner(Budget $budget): void
    {
        abort_unless($budget->user_id === auth()->id(), 403);
    }
}
