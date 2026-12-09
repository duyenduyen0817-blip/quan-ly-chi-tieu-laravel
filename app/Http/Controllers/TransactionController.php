<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransactionController extends Controller
{
    // Hien thi danh sach giao dich
    public function index(): View
    {
        $transactions = Transaction::with(['wallet', 'toWallet', 'category'])
            ->where('user_id', Auth::id())
            ->orderBy('transaction_date', 'desc')
            ->get();

        $wallets = Wallet::where('user_id', Auth::id())->get();
        $categories = Category::where('user_id', Auth::id())->get();

        return view('transactions.index', compact('transactions', 'wallets', 'categories'));
    }

    // Form them giao dich (co the lay du lieu nhap tu OCR hoa don)
    public function create(Request $request): View
    {
        $draft = $request->session()->get('ocr_transaction_draft');

        return view('transactions.create', [
            'draft' => is_array($draft) ? $draft : null,
            'wallets' => Wallet::where('user_id', Auth::id())->get(),
            'categories' => Category::where('user_id', Auth::id())->get(),
        ]);
    }

    // Them giao dich va cap nhat so du
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => 'required|in:income,expense,transfer',
            'wallet_id' => 'nullable|integer',
            'to_wallet_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'note' => 'nullable|string|max:1000',
        ]);

        try {
            DB::transaction(function () use ($data) {
                // Neu khong chon vi thi dung vi dau tien cua nguoi dung
                $walletQuery = Wallet::where('user_id', Auth::id())->lockForUpdate();

                $wallet = !empty($data['wallet_id'])
                    ? $walletQuery->findOrFail($data['wallet_id'])
                    : $walletQuery->orderBy('id')->first();

                if (!$wallet) {
                    throw new \Exception('Ban chua co vi nao, vui long tao vi truoc!');
                }

                $amount = $data['amount'];

                if ($data['type'] === 'income') {
                    $wallet->increment('balance', $amount);
                }

                if ($data['type'] === 'expense') {
                    if ($wallet->balance < $amount) {
                        throw new \Exception('So du vi khong du de chi tieu!');
                    }
                    $wallet->decrement('balance', $amount);
                }

                if ($data['type'] === 'transfer') {
                    if (empty($data['to_wallet_id'])) {
                        throw new \Exception('Vui long chon vi nhan!');
                    }

                    $toWallet = Wallet::where('user_id', Auth::id())
                        ->lockForUpdate()
                        ->findOrFail($data['to_wallet_id']);

                    if ($wallet->id === $toWallet->id) {
                        throw new \Exception('Vi gui va vi nhan phai khac nhau!');
                    }
                    if ($wallet->balance < $amount) {
                        throw new \Exception('So du vi khong du de chuyen!');
                    }

                    $wallet->decrement('balance', $amount);
                    $toWallet->increment('balance', $amount);
                }

                if (!empty($data['category_id'])) {
                    Category::where('user_id', Auth::id())->findOrFail($data['category_id']);
                }

                Transaction::create([
                    'user_id' => Auth::id(),
                    'wallet_id' => $wallet->id,
                    'to_wallet_id' => $data['type'] === 'transfer' ? $data['to_wallet_id'] : null,
                    'category_id' => $data['type'] === 'transfer' ? null : ($data['category_id'] ?? null),
                    'type' => $data['type'],
                    'amount' => $amount,
                    'transaction_date' => $data['transaction_date'],
                    'note' => $data['note'] ?? null,
                ]);
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        $request->session()->forget('ocr_transaction_draft');

        // Nhap tu Dashboard thi quay ve Dashboard (mo dung thang cua giao dich vua luu)
        if ($request->input('redirect_to') === 'dashboard') {
            return redirect()
                ->route('dashboard', ['month' => Carbon::parse($data['transaction_date'])->format('Y-m')])
                ->with('status', 'Đã lưu giao dịch thành công.');
        }

        return redirect()->route('transactions.index')
            ->with('success', 'Them giao dich thanh cong!');
    }
}