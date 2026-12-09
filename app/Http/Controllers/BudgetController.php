<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetController extends Controller
{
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

    public function index(Request $request): View
    {
        $month = $this->parseMonth($request->query('month'));

        $items = Budget::progress($request->user()->id, $month->format('Y-m'));

        return view('budgets.index', [
            'month'     => $month,
            'prevMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
            'items'     => $items,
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
