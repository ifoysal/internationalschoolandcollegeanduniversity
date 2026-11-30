<?php

use Illuminate\Support\Facades\Route;

    // Self-service portal (student / parent / teacher / staff).
    Route::get('/me', [\App\Http\Controllers\SelfService\MeController::class, 'dashboard'])
        ->name('self.dashboard');
    Route::post('/me/notices/read', [\App\Http\Controllers\SelfService\MeController::class, 'markNoticesRead'])
        ->name('self.notices.read');
    Route::post('/me/leave', [\App\Http\Controllers\SelfService\MeController::class, 'applyLeave'])
        ->middleware('permission:leave.apply')
        ->name('self.leave.store');
    Route::get('/me/results/{candidate}', [\App\Http\Controllers\SelfService\MeController::class, 'resultCard'])
        ->name('self.results.show');
    Route::get('/me/documents/student/{document}', [\App\Http\Controllers\SelfService\MeController::class, 'downloadStudentDocument'])
        ->name('self.documents.student.download');
    Route::get('/me/documents/employee/{document}', [\App\Http\Controllers\SelfService\MeController::class, 'downloadEmployeeDocument'])
        ->name('self.documents.employee.download');
