<?php
// Laravel 11/12: thêm vào routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('recurring:process')->dailyAt('00:05')->withoutOverlapping();

// Laravel 10: thêm vào App\Console\Kernel::schedule()
//   $schedule->command('recurring:process')->dailyAt('00:05')->withoutOverlapping();
//
// Trên server cần cron (Thành viên 3 cấu hình):
//   * * * * * cd /duong-dan-du-an && php artisan schedule:run >> /dev/null 2>&1
