<?php

use App\Http\Controllers\StudentPortal\StudentController;
use Illuminate\Support\Facades\Route;

// Student portal — own enrollments, academics, fees, library, notices.
Route::prefix('student')->name('student.')->group(function () {
    Route::get('/', [StudentController::class, 'dashboard'])
        ->name('dashboard');
    Route::get('/notices', [StudentController::class, 'notices'])
        ->name('notices.index');
    Route::post('/notices/read', [StudentController::class, 'markNoticesRead'])
        ->name('notices.read');
    Route::post('/assignments/{assignment}/submit', [StudentController::class, 'submitAssignment'])
        ->name('assignments.submit');
    Route::post('/homework/{homework}/submit', [StudentController::class, 'submitHomework'])
        ->name('homework.submit');
});
