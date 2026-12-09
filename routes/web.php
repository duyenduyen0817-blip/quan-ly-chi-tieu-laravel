<?php

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ReceiptOcrController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurringTransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/dashboard/export', [DashboardController::class, 'export'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard.export');

Route::get('/dashboard/export-xlsx', [DashboardController::class, 'exportXlsx'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard.export.xlsx');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/receipts/scan', [ReceiptOcrController::class, 'create'])->name('receipts.scan');
    Route::post('/receipts/scan', [ReceiptOcrController::class, 'scan'])->name('receipts.scan.process');
    Route::post('/receipts/prepare-transaction', [ReceiptOcrController::class, 'prepareTransaction'])
        ->name('receipts.prepare-transaction');

    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy'])->name('budgets.destroy');

    Route::get('/recurring', [RecurringTransactionController::class, 'index'])->name('recurring.index');
    Route::post('/recurring', [RecurringTransactionController::class, 'store'])->name('recurring.store');
    Route::post('/recurring/run', [RecurringTransactionController::class, 'run'])->name('recurring.run');
    Route::patch('/recurring/{recurring}/toggle', [RecurringTransactionController::class, 'toggle'])->name('recurring.toggle');
    Route::delete('/recurring/{recurring}', [RecurringTransactionController::class, 'destroy'])->name('recurring.destroy');

    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/test', function () {
        return 'Chào mừng Admin!';
    })->name('admin.test');
});

require __DIR__.'/auth.php';
