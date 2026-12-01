<?php

namespace App\Console\Commands;

use App\Models\RecurringTransaction;
use App\Services\TransactionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessRecurringTransactions extends Command
{
    protected $signature = 'recurring:process';
    protected $description = 'Tạo giao dịch từ các lịch định kỳ đã đến hạn';

    public function handle(TransactionService $transactions): int
    {
        $today   = today();
        $created = 0;

        RecurringTransaction::where('is_active', true)
            ->whereDate('next_run_date', '<=', $today)
            ->pluck('id')
            ->each(function ($id) use ($transactions, $today, &$created) {
                try {
                    DB::transaction(function () use ($id, $transactions, $today, &$created) {
                        // khoá dòng để 2 tiến trình chạy song song không tạo trùng
                        $r = RecurringTransaction::lockForUpdate()->find($id);

                        // chạy bù các kỳ bị bỏ lỡ, mỗi kỳ đúng 1 giao dịch
                        while ($r->is_active && $r->next_run_date->lte($today)
                            && (! $r->end_date || $r->next_run_date->lte($r->end_date))) {

                            $transactions->create($r->user_id, [
                                'wallet_id'        => $r->wallet_id,
                                'category_id'      => $r->category_id,
                                'type'             => $r->type,
                                'amount'           => $r->amount,
                                'transaction_date' => $r->next_run_date->toDateString(),
                                'note'             => '[Định kỳ] ' . $r->name,
                            ]);
                            $created++;

                            $r->last_run_date = $r->next_run_date;
                            $r->next_run_date = $r->computeNextDate($r->next_run_date);
                        }

                        if ($r->end_date && $r->next_run_date->gt($r->end_date)) {
                            $r->is_active = false; // hết hạn lịch
                        }
                        $r->save();
                    });
                } catch (\Throwable $e) {
                    Log::error("recurring:process lỗi lịch #{$id}: " . $e->getMessage());
                    $this->error("Lịch #{$id}: " . $e->getMessage());
                }
            });

        $this->info("Đã tạo {$created} giao dịch định kỳ.");
        return self::SUCCESS;
    }
}
