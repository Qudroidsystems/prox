<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Console\GuideController;
use App\Http\Controllers\Console\InsightsController;
use App\Http\Controllers\Console\LibraryController;
use App\Http\Controllers\Console\SalesController;
use App\Http\Controllers\Console\TicketController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\PeopleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// The SoleXpro website is at the root of the domain: routes/site.php.
require __DIR__.'/site.php';

// The church console: /console/...
Route::prefix('console')->group(function () {
Route::get('/install', [InstallController::class, 'show'])->name('install');
Route::post('/install', [InstallController::class, 'store'])->middleware('throttle:10,1');

Route::middleware('installed')->group(function () {
    Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('console');

    Route::middleware('guest')->group(function () {
        Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [LoginController::class, 'login']);
    });
    Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'active'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/account', [AccountController::class, 'show'])->name('account');
        Route::put('/account', [AccountController::class, 'update'])->name('account.update');
        Route::put('/account/password', [AccountController::class, 'password'])->name('account.password');
        Route::delete('/account/devices/{token}', [AccountController::class, 'forgetDevice'])->name('account.device');

        Route::middleware('can:users.manage')->group(function () {
            Route::get('/people', [PeopleController::class, 'index'])->name('people.index');
            Route::post('/people', [PeopleController::class, 'store'])->name('people.store');
            Route::put('/people/{person}', [PeopleController::class, 'update'])->name('people.update');
            Route::post('/people/{person}/toggle', [PeopleController::class, 'toggle'])->name('people.toggle');
            Route::put('/people/{person}/password', [PeopleController::class, 'password'])->name('people.password');
            Route::delete('/people/{person}', [PeopleController::class, 'destroy'])->name('people.destroy');
            Route::post('/people/{person}/roles', [PeopleController::class, 'assign'])->name('people.assign');
            Route::delete('/assignments/{assignment}', [PeopleController::class, 'unassign'])->name('assignments.destroy');
        });

        Route::middleware('can:roles.manage')->group(function () {
            Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
            Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
            Route::get('/roles/{role}', [RoleController::class, 'show'])->name('roles.show');
            Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
            Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
            Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
        });

        Route::middleware('can:programs.manage')->group(function () {
            Route::get('/programmes', [ProgramController::class, 'index'])->name('programs.index');
            Route::post('/programmes', [ProgramController::class, 'store'])->name('programs.store');
            Route::put('/programmes/{program}', [ProgramController::class, 'update'])->name('programs.update');
            Route::delete('/programmes/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');
        });

        // SoleXpro sales: licences, payments, trials and the versions on the website.
        Route::middleware('can:licences.manage')->prefix('sales')->name('sales.')->group(function () {
            Route::get('/', [SalesController::class, 'dashboard'])->name('overview');
            Route::get('/licences', [SalesController::class, 'licenses'])->name('licences');
            Route::post('/licences', [SalesController::class, 'issue'])->name('licences.issue');
            Route::post('/licences/{license}/status', [SalesController::class, 'setStatus'])->name('licences.status');
            Route::post('/licences/{license}/reset', [SalesController::class, 'resetComputers'])->name('licences.reset');
            Route::get('/payments', [SalesController::class, 'orders'])->name('payments');
            Route::get('/trials', [SalesController::class, 'trials'])->name('trials');
            Route::get('/discounts', [SalesController::class, 'coupons'])->name('coupons');
            Route::post('/discounts', [SalesController::class, 'addCoupon'])->name('coupons.add');
            Route::post('/discounts/{coupon}/toggle', [SalesController::class, 'toggleCoupon'])->name('coupons.toggle');
            Route::get('/versions', [SalesController::class, 'releases'])->name('versions');
            Route::post('/versions', [SalesController::class, 'addRelease'])->name('versions.add');
            Route::put('/versions/{release}', [SalesController::class, 'updateRelease'])->name('versions.update');
            Route::post('/versions/{release}/toggle', [SalesController::class, 'toggleRelease'])->name('versions.toggle');
        });

        Route::middleware('can:insights.view')->group(function () {
            Route::get('/insights', [InsightsController::class, 'index'])->name('insights');
            Route::get('/insights/reports/{report}', [InsightsController::class, 'showReport'])->name('insights.report');
            Route::post('/insights/reports/{report}', [InsightsController::class, 'report'])->name('insights.report.status');
        });
        Route::get('/audit', [InsightsController::class, 'audit'])->middleware('can:audit.view')->name('audit');

        // The website: help guides and messages from the contact page.
        Route::middleware('can:website.manage')->group(function () {
            Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
            Route::post('/guides', [GuideController::class, 'store'])->name('guides.store');
            Route::get('/guides/{guide:id}', [GuideController::class, 'edit'])->name('guides.edit');
            Route::put('/guides/{guide:id}', [GuideController::class, 'update'])->name('guides.update');
            Route::delete('/guides/{guide:id}', [GuideController::class, 'destroy'])->name('guides.destroy');
            Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
            Route::post('/library', [LibraryController::class, 'store'])->name('library.store');
            Route::put('/library/{item}', [LibraryController::class, 'update'])->name('library.update');
            Route::delete('/library/{item}', [LibraryController::class, 'destroy'])->name('library.destroy');
            Route::get('/messages', [TicketController::class, 'index'])->name('tickets.index');
            Route::get('/messages/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
            Route::post('/messages/{ticket}/reply', [TicketController::class, 'reply'])->name('tickets.reply');
            Route::post('/messages/{ticket}/status', [TicketController::class, 'status'])->name('tickets.status');
        });

        Route::middleware('can:settings.manage')->group(function () {
            Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
            Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        });
    });
});
});
