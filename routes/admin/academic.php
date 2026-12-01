<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AssessmentSchemeController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\FacultyController;
use App\Http\Controllers\Admin\GradingScaleController;
use App\Http\Controllers\Admin\PolicyController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\ShiftController;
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

        Route::middleware('permission:curricula.manage')->group(function () {
            Route::get('/grading-scales/create', [GradingScaleController::class, 'create'])->name('grading-scales.create');
            Route::get('/grading-scales/{scale}/edit', [GradingScaleController::class, 'edit'])->name('grading-scales.edit');
        });

        Route::middleware('permission:curricula.view')->group(function () {
            Route::get('/grading-scales', [GradingScaleController::class, 'index'])->name('grading-scales.index');
            Route::get('/grading-scales/{scale}', [GradingScaleController::class, 'show'])->name('grading-scales.show');
            Route::get('/grading-scales/{scale}/versions/{version}/edit', [GradingScaleController::class, 'editVersion'])->name('grading-scales.versions.edit');
            Route::get('/assessment-schemes', [AssessmentSchemeController::class, 'index'])->name('assessment-schemes.index');
            Route::get('/assessment-schemes/create', [AssessmentSchemeController::class, 'create'])->name('assessment-schemes.create');
            Route::get('/assessment-schemes/{scheme}/edit', [AssessmentSchemeController::class, 'edit'])->name('assessment-schemes.edit');
        });
        Route::middleware('permission:curricula.manage')->group(function () {
            Route::post('/grading-scales', [GradingScaleController::class, 'store'])->name('grading-scales.store');
            Route::put('/grading-scales/{scale}', [GradingScaleController::class, 'update'])->name('grading-scales.update');
            Route::post('/grading-scales/{scale}/versions', [GradingScaleController::class, 'storeVersion'])->name('grading-scales.versions.store');
            Route::put('/grading-scales/{scale}/versions/{version}', [GradingScaleController::class, 'updateVersion'])->name('grading-scales.versions.update');
            Route::post('/assessment-schemes', [AssessmentSchemeController::class, 'store'])->name('assessment-schemes.store');
            Route::put('/assessment-schemes/{scheme}', [AssessmentSchemeController::class, 'update'])->name('assessment-schemes.update');
        });

        Route::middleware('permission:programs.view')->group(function () {
            Route::get('/policies', [PolicyController::class, 'index'])->name('policies.index');
            Route::get('/policies/{kind}/create', [PolicyController::class, 'create'])->name('policies.create');
        });
        Route::middleware('permission:programs.manage')->group(function () {
            Route::post('/policies/{kind}', [PolicyController::class, 'store'])->name('policies.store');
        });

        // Academic calendar events.
        Route::middleware('permission:academic_years.view')->group(function () {
            Route::get('/calendar', [\App\Http\Controllers\Admin\AcademicCalendarController::class, 'index'])->name('calendar.index');
        });
        Route::middleware('permission:academic_years.manage')->group(function () {
            Route::post('/calendar', [\App\Http\Controllers\Admin\AcademicCalendarController::class, 'store'])->name('calendar.store');
            Route::put('/calendar/{event}', [\App\Http\Controllers\Admin\AcademicCalendarController::class, 'update'])->name('calendar.update');
            Route::delete('/calendar/{event}', [\App\Http\Controllers\Admin\AcademicCalendarController::class, 'destroy'])->name('calendar.destroy');
        });

        // Subject taxonomy (global reference data).
        Route::middleware('permission:subjects.view')->group(function () {
            Route::get('/subject-taxonomy', [\App\Http\Controllers\Admin\SubjectTaxonomyController::class, 'index'])->name('subject-taxonomy.index');
        });
        Route::middleware('permission:subjects.manage')->group(function () {
            Route::post('/subject-taxonomy/categories', [\App\Http\Controllers\Admin\SubjectTaxonomyController::class, 'storeCategory'])->name('subject-taxonomy.categories.store');
            Route::delete('/subject-taxonomy/categories/{category}', [\App\Http\Controllers\Admin\SubjectTaxonomyController::class, 'destroyCategory'])->name('subject-taxonomy.categories.destroy');
            Route::post('/subject-taxonomy/groups', [\App\Http\Controllers\Admin\SubjectTaxonomyController::class, 'storeGroup'])->name('subject-taxonomy.groups.store');
            Route::delete('/subject-taxonomy/groups/{group}', [\App\Http\Controllers\Admin\SubjectTaxonomyController::class, 'destroyGroup'])->name('subject-taxonomy.groups.destroy');
        });

        // Program groups & subject combinations.
        Route::middleware('permission:subjects.view')->group(function () {
            Route::get('/subject-combinations', [\App\Http\Controllers\Admin\SubjectCombinationController::class, 'index'])->name('subject-combinations.index');
        });
        Route::middleware('permission:subjects.manage')->group(function () {
            Route::post('/subject-combinations/groups', [\App\Http\Controllers\Admin\SubjectCombinationController::class, 'storeGroup'])->name('subject-combinations.groups.store');
            Route::delete('/subject-combinations/groups/{group}', [\App\Http\Controllers\Admin\SubjectCombinationController::class, 'destroyGroup'])->name('subject-combinations.groups.destroy');
            Route::post('/subject-combinations', [\App\Http\Controllers\Admin\SubjectCombinationController::class, 'storeCombination'])->name('subject-combinations.store');
            Route::put('/subject-combinations/{combination}/items', [\App\Http\Controllers\Admin\SubjectCombinationController::class, 'updateItems'])->name('subject-combinations.items.update');
            Route::delete('/subject-combinations/{combination}', [\App\Http\Controllers\Admin\SubjectCombinationController::class, 'destroyCombination'])->name('subject-combinations.destroy');
        });
