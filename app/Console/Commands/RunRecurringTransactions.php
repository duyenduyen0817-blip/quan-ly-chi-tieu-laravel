<?php

namespace App\Console\Commands;

use App\Models\RecurringTransaction;
use Illuminate\Console\Command;

class RunRecurringTransactions extends Command
{
    protected $signature = 'transactions:run-recurring';

    protected $description = 'Tạo các giao dịch định kỳ đã đến hạn';

    public function handle(): int
    {
        $count = RecurringTransaction::runDue();

        $this->info("Đã tạo {$count} giao dịch định kỳ.");

        return self::SUCCESS;
    }
}
