<?php

use Illuminate\Support\Facades\Route;

    // Teacher portal — employee profile, assignments, leave, payslips, notices.
    Route::prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/', [\App\Http\Controllers\TeacherPortal\TeacherController::class, 'dashboard'])
            ->name('dashboard');
        Route::get('/notices', [\App\Http\Controllers\TeacherPortal\TeacherController::class, 'notices'])
            ->name('notices.index');
        Route::post('/notices/read', [\App\Http\Controllers\TeacherPortal\TeacherController::class, 'markNoticesRead'])
            ->name('notices.read');
        Route::post('/leave', [\App\Http\Controllers\SelfService\MeController::class, 'applyLeave'])
            ->middleware('permission:leave.apply')
            ->name('leave.store');
    });
