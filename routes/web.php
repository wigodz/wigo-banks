<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::inertia('login', 'auth/Login')->name('login');
    Route::inertia('register', 'auth/Register')->name('register');

    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');

    Route::get('two-factor-challenge', [AuthController::class, 'twoFactorChallenge'])->name('two-factor.challenge');
    Route::post('two-factor-challenge', [AuthController::class, 'confirmTwoFactor'])->middleware('throttle:10,1')->name('two-factor.confirm');

    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:10,1')->name('password.email');

    Route::get('reset-password/code', [PasswordResetController::class, 'verify'])->name('password.verify');
    Route::post('reset-password/code', [PasswordResetController::class, 'confirm'])->middleware('throttle:10,1')->name('password.confirm');

    Route::get('reset-password', [PasswordResetController::class, 'create'])->name('password.create');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::inertia('transferencias', 'Transferencias')->name('transferencias');
    Route::inertia('historico', 'Historico')->name('historico');

    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::post('wallet/withdrawals/confirm', [WalletController::class, 'confirmWithdrawal'])
        ->middleware('throttle:6,1')
        ->name('wallet.withdrawals.confirm');

    Route::get('wallet/balance', [WalletController::class, 'balance'])->name('wallet.balance');
    Route::get('wallet/balance-history', [WalletController::class, 'balanceHistory'])->name('wallet.balance-history');
    Route::get('wallet/summary', [WalletController::class, 'summary'])->name('wallet.summary');
    Route::get('wallet/transactions', [WalletController::class, 'transactions'])->name('wallet.transactions');
    Route::get('wallet/history', [WalletController::class, 'history'])->name('wallet.history');
    Route::post('wallet/deposits', [WalletController::class, 'deposit'])->name('wallet.deposits.store');
    Route::get('wallet/recipients', [WalletController::class, 'recipients'])->name('wallet.recipients');
    Route::post('wallet/transfers', [WalletController::class, 'transfer'])->name('wallet.transfers.store');
    Route::post('wallet/withdrawals', [WalletController::class, 'requestWithdrawal'])->name('wallet.withdrawals.store');
    Route::post('wallet/reversals', [WalletController::class, 'reverse'])->name('wallet.reversals.store');
});
