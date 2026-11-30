<?php

use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Admin\CampusController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::get('/change-password', [PasswordController::class, 'edit'])
        ->name('password.change');
    Route::put('/change-password', [PasswordController::class, 'update'])
        ->name('password.update');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Institution administration portal.
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::middleware('permission:campus.create')->group(function () {
            Route::get('/campuses/create', [CampusController::class, 'create'])->name('campuses.create');
            Route::post('/campuses', [CampusController::class, 'store'])->name('campuses.store');
        });

        Route::middleware('permission:campus.view')->group(function () {
            Route::get('/campuses', [CampusController::class, 'index'])->name('campuses.index');
            Route::get('/campuses/{campus}', [CampusController::class, 'show'])->name('campuses.show');
        });

        Route::middleware('permission:campus.update')->group(function () {
            Route::get('/campuses/{campus}/edit', [CampusController::class, 'edit'])->name('campuses.edit');
            Route::put('/campuses/{campus}', [CampusController::class, 'update'])->name('campuses.update');
        });

        Route::middleware('permission:building.manage')->group(function () {
            Route::post('/campuses/{campus}/buildings', [BuildingController::class, 'store'])
                ->name('campuses.buildings.store');
            Route::post('/campuses/{campus}/rooms', [RoomController::class, 'store'])
                ->name('campuses.rooms.store');
        });

        Route::middleware('permission:users.create')->group(function () {
            Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
        });

        Route::middleware('permission:users.view')->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        });

        Route::middleware('permission:users.update')->group(function () {
            Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        });
    });
});
