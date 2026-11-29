<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

/**
 * LƯU Ý: đây là bản tạm để module định kỳ chạy được.
 * Thành viên 1 là người phụ trách nghiệp vụ này. Nếu TV1 đã có service/method
 * tạo giao dịch + cập nhật số dư thì XOÁ file này và đổi lời gọi trong
 * App\Console\Commands\ProcessRecurringTransactions cho khớp.
 */
class TransactionService
{
    public function create(int $userId, array $data): Transaction
    {
        return DB::transaction(function () use ($userId, $data) {
            $wallet = Wallet::where('user_id', $userId)
                ->lockForUpdate()
                ->findOrFail($data['wallet_id']);

            $transaction = Transaction::create([
                'user_id'          => $userId,
                'wallet_id'        => $wallet->id,
                'category_id'      => $data['category_id'],
                'type'             => $data['type'],
                'amount'           => $data['amount'],
                'transaction_date' => $data['transaction_date'],
                'note'             => $data['note'] ?? null,
            ]);

            $wallet->balance += $data['type'] === 'income' ? $data['amount'] : -$data['amount'];
            $wallet->save();

            return $transaction;
        });
    }
}
