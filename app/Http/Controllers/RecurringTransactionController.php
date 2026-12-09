<?php

namespace App\Http\Controllers;

use App\Models\RecurringTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecurringTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $items = RecurringTransaction::where('user_id', $request->user()->id)
            ->orderByDesc('is_active')
            ->orderBy('next_run_date')
            ->get();

        return view('recurring.index', [
            'items'       => $items,
            'frequencies' => RecurringTransaction::FREQUENCIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type'        => ['required', 'in:expense,income'],
            'amount'      => ['required', 'integer', 'min:1'],
            'note'        => ['nullable', 'string', 'max:255'],
            'wallet_id'   => ['nullable', 'integer', 'min:1'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'frequency'   => ['required', 'in:daily,weekly,monthly'],
            'start_date'  => ['required', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        RecurringTransaction::create([
            'user_id'       => $request->user()->id,
            'type'          => $data['type'],
            'amount'        => (int) $data['amount'],
            'note'          => $data['note'] ?? null,
            'wallet_id'     => $data['wallet_id'] ?? null,
            'category_id'   => $data['category_id'] ?? null,
            'frequency'     => $data['frequency'],
            'start_date'    => $data['start_date'],
            'next_run_date' => $data['start_date'],
            'end_date'      => $data['end_date'] ?? null,
            'is_active'     => true,
        ]);

        // Nếu ngày bắt đầu là hôm nay hoặc đã qua thì tạo giao dịch ngay
        $created = RecurringTransaction::runDue($request->user()->id);

        $message = 'Đã thêm giao dịch định kỳ.';
        if ($created > 0) {
            $message .= " Đã tạo {$created} giao dịch đến hạn.";
        }

        return redirect()->route('recurring.index')->with('status', $message);
    }

    public function toggle(Request $request, RecurringTransaction $recurring): RedirectResponse
    {
        abort_unless($recurring->user_id === $request->user()->id, 404);

        $recurring->update(['is_active' => ! $recurring->is_active]);

        return redirect()->route('recurring.index')
            ->with('status', $recurring->is_active ? 'Đã bật lại giao dịch định kỳ.' : 'Đã tạm dừng giao dịch định kỳ.');
    }

    public function destroy(Request $request, RecurringTransaction $recurring): RedirectResponse
    {
        abort_unless($recurring->user_id === $request->user()->id, 404);

        $recurring->delete();

        return redirect()->route('recurring.index')->with('status', 'Đã xóa giao dịch định kỳ.');
    }

    public function run(Request $request): RedirectResponse
    {
        $created = RecurringTransaction::runDue($request->user()->id);

        return redirect()->route('recurring.index')->with(
            'status',
            $created > 0 ? "Đã tạo {$created} giao dịch đến hạn." : 'Chưa có giao dịch nào đến hạn.'
        );
    }
}
