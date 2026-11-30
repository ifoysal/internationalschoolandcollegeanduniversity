<?php

use Illuminate\Support\Facades\Route;

    // Parent portal (guardians) — scoped to verified linked children.
    Route::prefix('parent')->name('parent.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ParentPortal\ParentController::class, 'dashboard'])
            ->name('dashboard');
        Route::get('/children', [\App\Http\Controllers\ParentPortal\ParentController::class, 'children'])
            ->name('children.index');
        Route::get('/children/{student}', [\App\Http\Controllers\ParentPortal\ParentController::class, 'show'])
            ->name('children.show');
        Route::get('/fees', [\App\Http\Controllers\ParentPortal\ParentController::class, 'fees'])
            ->name('fees.index');
        Route::get('/notices', [\App\Http\Controllers\ParentPortal\ParentController::class, 'notices'])
            ->name('notices.index');
        Route::post('/notices/read', [\App\Http\Controllers\ParentPortal\ParentController::class, 'markNoticesRead'])
            ->name('notices.read');
    });
