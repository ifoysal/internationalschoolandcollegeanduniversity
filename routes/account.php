<?php

use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\SecurityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Portal\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/change-password', [PasswordController::class, 'edit'])
    ->name('password.change');
Route::put('/change-password', [PasswordController::class, 'update'])
    ->name('password.update');

Route::get('/security', [SecurityController::class, 'edit'])
    ->name('security.edit');
Route::put('/security', [SecurityController::class, 'update'])
    ->name('security.update');
Route::delete('/security/sessions', [SecurityController::class, 'revokeOtherSessions'])
    ->name('security.sessions.destroy-others');
Route::delete('/security/sessions/{session}', [SecurityController::class, 'revokeSession'])
    ->name('security.sessions.destroy');

// Authenticator-app (TOTP) enrollment.
Route::post('/security/two-factor', [SecurityController::class, 'startTwoFactor'])
    ->name('security.two-factor.start');
Route::get('/security/two-factor', [SecurityController::class, 'showTwoFactorSetup'])
    ->name('security.two-factor.setup');
Route::post('/security/two-factor/confirm', [SecurityController::class, 'confirmTwoFactor'])
    ->name('security.two-factor.confirm');
Route::post('/security/two-factor/cancel', [SecurityController::class, 'cancelTwoFactorSetup'])
    ->name('security.two-factor.cancel');
Route::delete('/security/two-factor', [SecurityController::class, 'disableTwoFactor'])
    ->name('security.two-factor.destroy');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');

// Portal workspace switching (role/campus context).
Route::get('/portal', [PortalController::class, 'select'])->name('portal.select');
Route::post('/portal/switch', [PortalController::class, 'switch'])->name('portal.switch');
Route::post('/portal/campus', [PortalController::class, 'switchCampus'])->name('portal.campus');
Route::post('/portal/year', [PortalController::class, 'switchYear'])->name('portal.year');
Route::post('/portal/term', [PortalController::class, 'switchTerm'])->name('portal.term');

Route::redirect('/admin', '/admin/dashboard');
