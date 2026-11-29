<?php
// DÁN đoạn này vào routes/web.php (bên trong/kế bên nhóm middleware 'auth' do Thành viên 3 tạo)
// và thêm các dòng use bên dưới lên đầu file.

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\RecurringTransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'chartData'])->name('dashboard.chart-data');

    Route::resource('budgets', BudgetController::class)->except('show');

    Route::resource('recurring', RecurringTransactionController::class)->except('show');
    Route::patch('recurring/{recurring}/toggle', [RecurringTransactionController::class, 'toggle'])->name('recurring.toggle');

    Route::get('/export', [ExportController::class, 'index'])->name('export.index');
    Route::get('/export/transactions', [ExportController::class, 'transactions'])->name('export.transactions');
    Route::get('/export/report', [ExportController::class, 'report'])->name('export.report');
});
