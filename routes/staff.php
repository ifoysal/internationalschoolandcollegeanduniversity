<?php

use Illuminate\Support\Facades\Route;

    // Staff portal — employee profile, leave, payslips, documents, notices.
    Route::prefix('staff')->name('staff.')->group(function () {
        Route::get('/', [\App\Http\Controllers\StaffPortal\StaffController::class, 'dashboard'])
            ->name('dashboard');
        Route::get('/notices', [\App\Http\Controllers\StaffPortal\StaffController::class, 'notices'])
            ->name('notices.index');
        Route::post('/notices/read', [\App\Http\Controllers\StaffPortal\StaffController::class, 'markNoticesRead'])
            ->name('notices.read');
        Route::post('/leave', [\App\Http\Controllers\SelfService\MeController::class, 'applyLeave'])
            ->middleware('permission:leave.apply')
            ->name('leave.store');
    });
