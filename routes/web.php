<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::get('/change-password', [PasswordController::class, 'edit'])
        ->name('password.change');
    Route::put('/change-password', [PasswordController::class, 'update'])
        ->name('password.update');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Institution administration portal (Phase 1 entry point).
    Route::prefix('admin')->name('admin.')->middleware('permission:institution.view')
        ->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('dashboard');
        });
});
