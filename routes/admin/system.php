<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\SettingsController;
        // System settings (institution profile + module preferences).
        Route::middleware('permission:institution.manage')->group(function () {
            Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
            Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        });
