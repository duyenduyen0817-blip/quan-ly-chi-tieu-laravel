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
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    // Hiển thị danh sách giao dịch
    public function index(): View
    {
        $userId = Auth::id();

        $transactions = Transaction::with(['wallet', 'toWallet', 'category'])
            ->where('user_id', $userId)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        return view('transactions.index', compact('transactions'));
    }

    // Form thêm giao dịch (có thể lấy dữ liệu nháp từ OCR hóa đơn)
    public function create(Request $request): View
    {
        $userId = Auth::id();
        $draft = $request->session()->get('ocr_transaction_draft');

        return view('transactions.create', [
            'draft' => is_array($draft) ? $draft : null,
            'wallets' => Wallet::where('user_id', $userId)->orderBy('name')->get(),
            'categories' => Category::where('user_id', $userId)->orderBy('name')->get(),
        ]);
    }

    // Thêm giao dịch và cập nhật số dư
    public function store(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        $data = $request->validate([
            'type' => 'required|in:income,expense,transfer',
            'wallet_id' => [
                'nullable',
                'integer',
                Rule::exists('wallets', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'to_wallet_id' => [
                'nullable',
                'integer',
                Rule::exists('wallets', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'amount' => 'required|numeric|min:1',
            'transaction_date' => 'required|date',
            'note' => 'nullable|string|max:1000',
        ]);

        try {
            DB::transaction(function () use ($data, $userId) {
                $walletQuery = Wallet::where('user_id', $userId)->lockForUpdate();

                $wallet = !empty($data['wallet_id'])
                    ? $walletQuery->findOrFail($data['wallet_id'])
                    : $walletQuery->orderBy('id')->first();

                if (!$wallet) {
                    throw new \RuntimeException('Bạn chưa có ví nào, vui lòng tạo ví trước.');
                }

                $amount = $data['amount'];

                if ($data['type'] === 'income') {
                    $wallet->increment('balance', $amount);
                }

                if ($data['type'] === 'expense') {
                    if ($wallet->balance < $amount) {
                        throw new \RuntimeException('Số dư ví không đủ để chi tiêu.');
                    }
                    $wallet->decrement('balance', $amount);
                }

                if ($data['type'] === 'transfer') {
                    if (empty($data['to_wallet_id'])) {
                        throw new \RuntimeException('Vui lòng chọn ví nhận.');
                    }

                    $toWallet = Wallet::where('user_id', $userId)
                        ->lockForUpdate()
                        ->findOrFail($data['to_wallet_id']);

                    if ($wallet->id === $toWallet->id) {
                        throw new \RuntimeException('Ví gửi và ví nhận phải khác nhau.');
                    }
                    if ($wallet->balance < $amount) {
                        throw new \RuntimeException('Số dư ví không đủ để chuyển.');
                    }

                    $wallet->decrement('balance', $amount);
                    $toWallet->increment('balance', $amount);
                }

                Transaction::create([
                    'user_id' => $userId,
                    'wallet_id' => $wallet->id,
                    'to_wallet_id' => $data['type'] === 'transfer' ? $data['to_wallet_id'] : null,
                    'category_id' => $data['type'] === 'transfer' ? null : ($data['category_id'] ?? null),
                    'type' => $data['type'],
                    'amount' => $amount,
                    'transaction_date' => $data['transaction_date'],
                    'note' => $data['note'] ?? null,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        $request->session()->forget('ocr_transaction_draft');

        if ($request->input('redirect_to') === 'dashboard') {
            return redirect()
                ->route('dashboard', ['month' => Carbon::parse($data['transaction_date'])->format('Y-m')])
                ->with('status', 'Đã lưu giao dịch thành công.');
        }

        return redirect()->route('transactions.index')
            ->with('status', 'Đã lưu giao dịch thành công.');
    }
}
