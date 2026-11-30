<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AttendanceCorrectionController;
use App\Http\Controllers\Admin\AttendanceDeviceController;
use App\Http\Controllers\Admin\AttendanceSessionController;
use App\Http\Controllers\Admin\EmployeeAttendanceController;
        // Attendance sessions (Phase 5)
        Route::middleware('permission:attendance.view')->group(function () {
            Route::get('/attendance', [AttendanceSessionController::class, 'index'])->name('attendance.index');
            Route::get('/attendance-corrections', [AttendanceCorrectionController::class, 'index'])->name('attendance-corrections.index');
        });
        Route::middleware('permission:attendance.correct')->group(function () {
            Route::post('/attendance-records/{studentAttendance}/corrections', [AttendanceCorrectionController::class, 'store'])->name('attendance-corrections.store');
        });
        Route::middleware('permission:attendance.approve')->group(function () {
            Route::post('/attendance-corrections/{attendanceCorrection}/decide', [AttendanceCorrectionController::class, 'decide'])->name('attendance-corrections.decide');
        });
        Route::middleware('permission:attendance.manage')->group(function () {
            Route::get('/attendance/create', [AttendanceSessionController::class, 'create'])->name('attendance.create');
            Route::post('/attendance', [AttendanceSessionController::class, 'store'])->name('attendance.store');
            Route::put('/attendance/{attendanceSession}', [AttendanceSessionController::class, 'update'])->name('attendance.update');
            Route::post('/attendance/{attendanceSession}/close', [AttendanceSessionController::class, 'close'])->name('attendance.close');

            Route::get('/employee-attendance', [EmployeeAttendanceController::class, 'index'])->name('employee-attendance.index');
            Route::post('/employee-attendance', [EmployeeAttendanceController::class, 'upsert'])->name('employee-attendance.upsert');

            Route::get('/attendance-devices', [AttendanceDeviceController::class, 'index'])->name('attendance-devices.index');
            Route::post('/attendance-devices', [AttendanceDeviceController::class, 'store'])->name('attendance-devices.store');
            Route::put('/attendance-devices/{attendanceDevice}', [AttendanceDeviceController::class, 'update'])->name('attendance-devices.update');
            Route::post('/attendance-devices/{attendanceDevice}/import', [AttendanceDeviceController::class, 'import'])->name('attendance-devices.import');
        });
        Route::middleware('permission:attendance.view')->group(function () {
            Route::get('/attendance/{attendanceSession}', [AttendanceSessionController::class, 'show'])->name('attendance.show');
        });
