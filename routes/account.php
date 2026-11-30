<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Portal\PortalController;
    Route::get('/change-password', [PasswordController::class, 'edit'])
        ->name('password.change');
    Route::put('/change-password', [PasswordController::class, 'update'])
        ->name('password.update');

    Route::get('/security', [\App\Http\Controllers\Auth\SecurityController::class, 'edit'])
        ->name('security.edit');
    Route::put('/security', [\App\Http\Controllers\Auth\SecurityController::class, 'update'])
        ->name('security.update');


    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Portal workspace switching (role/campus context).
    Route::get('/portal', [PortalController::class, 'select'])->name('portal.select');
    Route::post('/portal/switch', [PortalController::class, 'switch'])->name('portal.switch');
    Route::post('/portal/campus', [PortalController::class, 'switchCampus'])->name('portal.campus');

    Route::redirect('/admin', '/admin/dashboard');
