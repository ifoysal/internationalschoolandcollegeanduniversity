<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\ExaminationSessionController;
use App\Http\Controllers\Admin\MarkEntryController;
use App\Http\Controllers\Admin\ResultController;
use App\Http\Controllers\Admin\ResultCorrectionController;
use App\Http\Controllers\Admin\SemesterResultController;
        // Examinations & results (Phase 5). Manage routes register first so
        // /create paths are not captured by {examinationSession}/{exam} wildcards.
        Route::middleware('permission:exams.manage')->group(function () {
            Route::get('/exam-sessions/create', [ExaminationSessionController::class, 'create'])->name('exam-sessions.create');
            Route::post('/exam-sessions', [ExaminationSessionController::class, 'store'])->name('exam-sessions.store');
            Route::get('/exam-sessions/{examinationSession}/edit', [ExaminationSessionController::class, 'edit'])->name('exam-sessions.edit');
            Route::put('/exam-sessions/{examinationSession}', [ExaminationSessionController::class, 'update'])->name('exam-sessions.update');

            Route::get('/exam-sessions/{examinationSession}/exams/create', [ExamController::class, 'create'])->name('exams.create');
            Route::post('/exam-sessions/{examinationSession}/exams', [ExamController::class, 'store'])->name('exams.store');
            Route::get('/exam-sessions/{examinationSession}/exams/{exam}/edit', [ExamController::class, 'edit'])->name('exams.edit');
            Route::put('/exam-sessions/{examinationSession}/exams/{exam}', [ExamController::class, 'update'])->name('exams.update');
            Route::post('/exam-sessions/{examinationSession}/exams/{exam}/subjects', [ExamController::class, 'storeSubject'])->name('exams.subjects.store');
            Route::delete('/exam-sessions/{examinationSession}/exams/{exam}/subjects/{examSubject}', [ExamController::class, 'destroySubject'])->name('exams.subjects.destroy');
            Route::post('/exam-sessions/{examinationSession}/exams/{exam}/candidates/generate', [ExamController::class, 'generateCandidates'])->name('exams.candidates.generate');
        });
        Route::middleware('permission:marks.enter')->group(function () {
            Route::get('/exam-sessions/{examinationSession}/exams/{exam}/subjects/{examSubject}/marks', [MarkEntryController::class, 'sheet'])->name('marks.sheet');
            Route::put('/exam-sessions/{examinationSession}/exams/{exam}/subjects/{examSubject}/marks', [MarkEntryController::class, 'update'])->name('marks.update');
            Route::post('/exam-sessions/{examinationSession}/exams/{exam}/subjects/{examSubject}/marks/submit', [MarkEntryController::class, 'submit'])->name('marks.submit');
        });
        Route::middleware('permission:marks.moderate')->group(function () {
            Route::post('/exam-sessions/{examinationSession}/exams/{exam}/subjects/{examSubject}/marks/moderate', [MarkEntryController::class, 'moderate'])->name('marks.moderate');
        });
        Route::middleware('permission:exams.view')->group(function () {
            Route::get('/exam-sessions', [ExaminationSessionController::class, 'index'])->name('exam-sessions.index');
            Route::get('/exam-sessions/{examinationSession}', [ExaminationSessionController::class, 'show'])->name('exam-sessions.show');
            Route::get('/exam-sessions/{examinationSession}/exams/{exam}', [ExamController::class, 'show'])->name('exams.show');
            Route::get('/exam-sessions/{examinationSession}/exams/{exam}/results', [ResultController::class, 'index'])->name('results.index');
        });
        Route::middleware('permission:exams.manage')->group(function () {
            Route::post('/exam-sessions/{examinationSession}/exams/{exam}/results/calculate', [ResultController::class, 'calculate'])->name('results.calculate');
        });
        Route::middleware('permission:results.approve')->group(function () {
            Route::post('/exam-sessions/{examinationSession}/exams/{exam}/results/publish', [ResultController::class, 'publish'])->name('results.publish');
        });
        Route::middleware('permission:results.view')->group(function () {
            Route::get('/exam-sessions/{examinationSession}/exams/{exam}/corrections', [ResultCorrectionController::class, 'index'])->name('result-corrections.index');
            Route::get('/semester-results', [SemesterResultController::class, 'terms'])->name('semester-results.terms');
            Route::get('/semester-results/{academicTerm}', [SemesterResultController::class, 'index'])->name('semester-results.index');
            Route::get('/transcripts', [SemesterResultController::class, 'transcripts'])->name('transcripts.index');
        });
        Route::middleware('permission:results.correct')->group(function () {
            Route::post('/exam-sessions/{examinationSession}/exams/{exam}/corrections', [ResultCorrectionController::class, 'store'])->name('result-corrections.store');
        });
        Route::middleware('permission:results.approve')->group(function () {
            Route::post('/result-corrections/{resultCorrection}/decide', [ResultCorrectionController::class, 'decide'])->name('result-corrections.decide');
            Route::post('/semester-results/{academicTerm}/calculate', [SemesterResultController::class, 'calculate'])->name('semester-results.calculate');
            Route::post('/transcripts', [SemesterResultController::class, 'issueTranscript'])->name('transcripts.issue');
        });
