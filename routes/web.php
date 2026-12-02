
<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    
    Route::get('/wallets', [WalletController::class, 'index'])
        ->name('wallets.index');

    Route::post('/wallets', [WalletController::class, 'store'])
        ->name('wallets.store');

    Route::put('/wallets/{id}', [WalletController::class, 'update'])
        ->name('wallets.update');

    Route::delete('/wallets/{id}', [WalletController::class, 'destroy'])
        ->name('wallets.destroy');

    
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    Route::get('/transactions', [TransactionController::class, 'index'])
        ->name('transactions.index');

    Route::post('/transactions', [TransactionController::class, 'store'])
        ->name('transactions.store');
});
 
require __DIR__.'/auth.php';
