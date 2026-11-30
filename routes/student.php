<?php

use Illuminate\Support\Facades\Route;

    // Student portal — own enrollments, academics, fees, library, notices.
    Route::prefix('student')->name('student.')->group(function () {
        Route::get('/', [\App\Http\Controllers\StudentPortal\StudentController::class, 'dashboard'])
            ->name('dashboard');
        Route::get('/notices', [\App\Http\Controllers\StudentPortal\StudentController::class, 'notices'])
            ->name('notices.index');
        Route::post('/notices/read', [\App\Http\Controllers\StudentPortal\StudentController::class, 'markNoticesRead'])
            ->name('notices.read');
    });
