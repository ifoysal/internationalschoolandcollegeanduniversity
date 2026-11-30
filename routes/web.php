<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Admin\CampusController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\FacultyController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\SubjectController;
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

        // Academic structure.
        Route::middleware('permission:academic_years.view')->group(function () {
            Route::get('/academic-years', [AcademicYearController::class, 'index'])->name('academic-years.index');
        });
        Route::middleware('permission:academic_years.manage')->group(function () {
            Route::get('/academic-years/create', [AcademicYearController::class, 'create'])->name('academic-years.create');
            Route::post('/academic-years', [AcademicYearController::class, 'store'])->name('academic-years.store');
            Route::get('/academic-years/{academicYear}/edit', [AcademicYearController::class, 'edit'])->name('academic-years.edit');
            Route::put('/academic-years/{academicYear}', [AcademicYearController::class, 'update'])->name('academic-years.update');
        });

        Route::middleware('permission:faculties.view')->group(function () {
            Route::get('/faculties', [FacultyController::class, 'index'])->name('faculties.index');
        });
        Route::middleware('permission:faculties.manage')->group(function () {
            Route::get('/faculties/create', [FacultyController::class, 'create'])->name('faculties.create');
            Route::post('/faculties', [FacultyController::class, 'store'])->name('faculties.store');
            Route::get('/faculties/{faculty}/edit', [FacultyController::class, 'edit'])->name('faculties.edit');
            Route::put('/faculties/{faculty}', [FacultyController::class, 'update'])->name('faculties.update');
        });

        Route::middleware('permission:departments.view')->group(function () {
            Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        });
        Route::middleware('permission:departments.manage')->group(function () {
            Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
            Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
            Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
            Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        });

        Route::middleware('permission:programs.view')->group(function () {
            Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
        });
        Route::middleware('permission:programs.manage')->group(function () {
            Route::get('/programs/create', [ProgramController::class, 'create'])->name('programs.create');
            Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
            Route::get('/programs/{program}/edit', [ProgramController::class, 'edit'])->name('programs.edit');
            Route::put('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
        });

        Route::middleware('permission:classes.view')->group(function () {
            Route::get('/classes', [SchoolClassController::class, 'index'])->name('classes.index');
        });
        Route::middleware('permission:classes.manage')->group(function () {
            Route::get('/classes/create', [SchoolClassController::class, 'create'])->name('classes.create');
            Route::post('/classes', [SchoolClassController::class, 'store'])->name('classes.store');
            Route::get('/classes/{class}/edit', [SchoolClassController::class, 'edit'])->name('classes.edit');
            Route::put('/classes/{class}', [SchoolClassController::class, 'update'])->name('classes.update');
        });

        Route::middleware('permission:classes.view')->group(function () {
            Route::get('/sections', [SectionController::class, 'index'])->name('sections.index');
            Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
        });
        Route::middleware('permission:classes.manage')->group(function () {
            Route::get('/sections/create', [SectionController::class, 'create'])->name('sections.create');
            Route::post('/sections', [SectionController::class, 'store'])->name('sections.store');
            Route::get('/sections/{section}/edit', [SectionController::class, 'edit'])->name('sections.edit');
            Route::put('/sections/{section}', [SectionController::class, 'update'])->name('sections.update');

            Route::get('/shifts/create', [ShiftController::class, 'create'])->name('shifts.create');
            Route::post('/shifts', [ShiftController::class, 'store'])->name('shifts.store');
            Route::get('/shifts/{shift}/edit', [ShiftController::class, 'edit'])->name('shifts.edit');
            Route::put('/shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');
        });

        Route::middleware('permission:curricula.view')->group(function () {
            Route::get('/curricula', [CurriculumController::class, 'index'])->name('curricula.index');
            Route::get('/curricula/{version}', [CurriculumController::class, 'show'])->name('curricula.show');
        });
        Route::middleware('permission:curricula.manage')->group(function () {
            Route::post('/curricula/{version}/subjects', [CurriculumController::class, 'storeSubject'])->name('curricula.subjects.store');
            Route::delete('/curricula/{version}/subjects/{mapping}', [CurriculumController::class, 'destroySubject'])->name('curricula.subjects.destroy');
        });

        Route::middleware('permission:subjects.view')->group(function () {
            Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
        });
        Route::middleware('permission:subjects.manage')->group(function () {
            Route::get('/subjects/create', [SubjectController::class, 'create'])->name('subjects.create');
            Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
            Route::get('/subjects/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
            Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
        });
    });
});
