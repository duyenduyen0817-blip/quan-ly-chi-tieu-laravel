<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiptOcrController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // Ho so ca nhan
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Quet hoa don OCR
    Route::get('/receipts/scan', [ReceiptOcrController::class, 'create'])->name('receipts.scan');
    Route::post('/receipts/scan', [ReceiptOcrController::class, 'scan'])->name('receipts.scan.process');
    Route::post('/receipts/prepare-transaction', [ReceiptOcrController::class, 'prepareTransaction'])
        ->name('receipts.prepare-transaction');

    // Vi
    Route::get('/wallets', [WalletController::class, 'index'])->name('wallets.index');
    Route::post('/wallets', [WalletController::class, 'store'])->name('wallets.store');
    Route::put('/wallets/{id}', [WalletController::class, 'update'])->name('wallets.update');
    Route::delete('/wallets/{id}', [WalletController::class, 'destroy'])->name('wallets.destroy');

    // Giao dich
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/test', function () {
        return 'Chao mung Admin!';
    })->name('admin.test');
});

require __DIR__.'/auth.php';