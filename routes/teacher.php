<?php

use App\Http\Controllers\SelfService\MeController;
use App\Http\Controllers\TeacherPortal\ClassroomController;
use App\Http\Controllers\TeacherPortal\TeacherController;
use Illuminate\Support\Facades\Route;

// Teacher portal — employee profile, assignments, leave, payslips, notices.
Route::prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/', [TeacherController::class, 'dashboard'])
        ->name('dashboard');
    Route::get('/notices', [TeacherController::class, 'notices'])
        ->name('notices.index');
    Route::post('/notices/read', [TeacherController::class, 'markNoticesRead'])
        ->name('notices.read');
    Route::post('/leave', [MeController::class, 'applyLeave'])
        ->middleware('permission:leave.apply')
        ->name('leave.store');

    // Classroom workflows — scoped to the teacher's own assignments.
    Route::get('/classes', [ClassroomController::class, 'classes'])
        ->name('classes.index');
    Route::get('/classes/{assignment}', [ClassroomController::class, 'classShow'])
        ->name('classes.show');
    Route::get('/attendance', [ClassroomController::class, 'attendance'])
        ->name('attendance.index');
    Route::post('/attendance', [ClassroomController::class, 'storeAttendance'])
        ->name('attendance.store');
    Route::get('/attendance/{session}', [ClassroomController::class, 'showAttendance'])
        ->name('attendance.show');
    Route::put('/attendance/{session}', [ClassroomController::class, 'updateAttendance'])
        ->name('attendance.update');
    Route::post('/attendance/{session}/close', [ClassroomController::class, 'closeAttendance'])
        ->name('attendance.close');
    Route::get('/homework/{homework}', [ClassroomController::class, 'homeworkShow'])
        ->name('homework.show');
    Route::post('/homework/{homework}/grade', [ClassroomController::class, 'gradeHomework'])
        ->name('homework.grade');
});
