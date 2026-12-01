<?php

use App\Http\Controllers\Admin\AdminSearchController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SystemInfoController;
use Illuminate\Support\Facades\Route;

// System settings (institution profile + module preferences).
Route::middleware('permission:institution.manage')->group(function () {
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/system', [SystemInfoController::class, 'index'])->name('system.info');
});

// Audit trail (append-only log browser + CSV export).
Route::middleware('permission:audit.view')->group(function () {
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});
Route::middleware('permission:audit.export')->group(function () {
    Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
});

// Global search across core entities.
Route::get('/search', [AdminSearchController::class, 'index'])
    ->middleware('permission:students.view,users.view,invoices.view,campus.view')
    ->name('search.index');

// Import batches & background job observability.
Route::middleware('permission:audit.view')->group(function () {
    Route::get('/system-jobs', [\App\Http\Controllers\Admin\SystemJobsController::class, 'index'])->name('system-jobs.index');
});

// System integrations registry.
Route::middleware('permission:integrations.manage')->group(function () {
    Route::get('/integrations', [\App\Http\Controllers\Admin\SystemIntegrationController::class, 'index'])->name('integrations.index');
    Route::put('/integrations/{integration}', [\App\Http\Controllers\Admin\SystemIntegrationController::class, 'update'])->name('integrations.update');
    Route::post('/integrations/{integration}/toggle', [\App\Http\Controllers\Admin\SystemIntegrationController::class, 'toggle'])->name('integrations.toggle');
    Route::post('/integrations/{integration}/test', [\App\Http\Controllers\Admin\SystemIntegrationController::class, 'test'])->name('integrations.test');
});
