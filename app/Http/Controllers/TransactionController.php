<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function create(Request $request): View
    {
        $draft = $request->session()->get('ocr_transaction_draft');

        return view('transactions.create', [
            'draft' => is_array($draft) ? $draft : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:expense,income'],
            'amount' => ['required', 'integer', 'min:1'],
            'transaction_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
            'wallet_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
        ]);

        $payload = [
            'type' => $validated['type'],
            'amount' => (int) $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'note' => $validated['note'] ?? null,
            'user_id' => $request->user()?->id,
        ];

        if (Schema::hasColumn('transactions', 'wallet_id') && isset($validated['wallet_id'])) {
            $payload['wallet_id'] = (int) $validated['wallet_id'];
        }

        if (Schema::hasColumn('transactions', 'category_id') && isset($validated['category_id'])) {
            $payload['category_id'] = (int) $validated['category_id'];
        }

        Transaction::create($payload);

        $request->session()->forget('ocr_transaction_draft');

        // Nhập từ Dashboard thì quay về Dashboard (mở đúng tháng của giao dịch vừa lưu)
        if ($request->input('redirect_to') === 'dashboard') {
            return redirect()
                ->route('dashboard', ['month' => \Carbon\Carbon::parse($validated['transaction_date'])->format('Y-m')])
                ->with('status', 'Đã lưu giao dịch thành công.');
        }

        return redirect()
            ->route('transactions.create')
            ->with('status', 'Đã lưu giao dịch thành công.');
    }
}
