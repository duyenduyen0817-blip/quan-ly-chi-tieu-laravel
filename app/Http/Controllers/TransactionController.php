<?php
namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    // Hien thi danh sach giao dich
    public function index()
    {
        $transactions = Transaction::with([
            'wallet',
            'toWallet',
            'category'
        ])
        ->where('user_id', Auth::id())
        ->orderBy('transaction_date', 'desc')
        ->get();

        $wallets = Wallet::where('user_id', Auth::id())->get();

        $categories = Category::where('user_id', Auth::id())->get();

        return view('transactions.index', compact(
            'transactions',
            'wallets',
            'categories'
        ));
    }

    // Them giao dich va cap nhat so du
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:income,expense,transfer',
            'wallet_id' => 'required|integer',
            'to_wallet_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'note' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($data) {

            $wallet = Wallet::where('user_id', Auth::id())
                ->lockForUpdate()
                ->findOrFail($data['wallet_id']);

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
                Category::where('user_id', Auth::id())
                    ->findOrFail($data['category_id']);
            }

            Transaction::create([
                'user_id' => Auth::id(),
                'wallet_id' => $wallet->id,
                'to_wallet_id' => $data['type'] === 'transfer'
                    ? $data['to_wallet_id']
                    : null,
                'category_id' => $data['type'] === 'transfer'
                    ? null
                    : ($data['category_id'] ?? null),
                'type' => $data['type'],
                'amount' => $amount,
                'transaction_date' => $data['transaction_date'],
                'note' => $data['note'] ?? null,
            ]);
        });

        return redirect()->back()
            ->with('success', 'Them giao dich thanh cong!');
    }
}