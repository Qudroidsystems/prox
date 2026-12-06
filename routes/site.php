<?php

use App\Http\Controllers\Site\BuyController;
use App\Http\Controllers\Site\CustomerAccountController;
use App\Http\Controllers\Site\CustomerAuthController;
use App\Http\Controllers\Site\SiteController;
use Illuminate\Support\Facades\Route;

/*
 * The SOLEDAYO Xpro website, at the root of the domain: the public pages, downloads, buying with
 * Paystack, and customers' own accounts (licences and computers). Customers sign in with the
 * 'customer' guard, separately from the church console's staff (/console).
 */
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/pricing', [SiteController::class, 'pricing'])->name('pricing');
Route::get('/download/{platform}', [SiteController::class, 'download'])->whereIn('platform', ['mac', 'windows'])->name('download');
Route::get('/soledayo-x', [SiteController::class, 'timer'])->name('timer');
Route::get('/soledayo-x/download/{platform}', [SiteController::class, 'downloadTimer'])->whereIn('platform', ['mac', 'windows'])->name('timer.download');

Route::middleware('guest:customer')->group(function () {
    Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('site.login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('site.register');
    Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [CustomerAuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [CustomerAuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [CustomerAuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [CustomerAuthController::class, 'reset'])->name('password.update');
});

Route::middleware('auth:customer')->group(function () {
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('site.logout');
    Route::get('/account', [CustomerAccountController::class, 'show'])->name('site.account');
    Route::put('/account', [CustomerAccountController::class, 'update'])->name('site.account.update');
    Route::delete('/account/computers/{activation}', [CustomerAccountController::class, 'removeComputer'])->name('site.account.computer');
    Route::get('/buy/{plan}', [BuyController::class, 'show'])->name('buy');
    Route::post('/buy/{plan}', [BuyController::class, 'start'])->middleware('throttle:10,1');
});

Route::get('/paystack/callback', [BuyController::class, 'callback'])->name('paystack.callback');
Route::post('/paystack/webhook', [BuyController::class, 'webhook'])->name('paystack.webhook');
