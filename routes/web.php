<?php
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ReceiptOcrController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/receipts/scan', [ReceiptOcrController::class, 'create'])->name('receipts.scan');
    Route::post('/receipts/scan', [ReceiptOcrController::class, 'scan'])->name('receipts.scan.process');
    Route::post('/receipts/prepare-transaction', [ReceiptOcrController::class, 'prepareTransaction'])
    ->name('receipts.prepare-transaction');
});
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/test', function () {
        return 'Chào mừng Admin!';
    })->name('admin.test');
    Route::middleware('auth')->group(function () {
    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
});
});
require __DIR__.'/auth.php';
