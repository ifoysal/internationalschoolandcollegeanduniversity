<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AdmissionApplicationController;
use App\Http\Controllers\Admin\AdmissionSessionController;
use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\ClassRoutineController;
use App\Http\Controllers\Admin\DesignationController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\FileDownloadController;
use App\Http\Controllers\Admin\HomeworkController;
use App\Http\Controllers\Admin\LeaveApplicationController;
use App\Http\Controllers\Admin\LeaveTypeController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherAssignmentController;
        // Students & enrollment (Phase 4)
        Route::middleware('permission:students.manage')->group(function () {
            Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
            Route::post('/students', [StudentController::class, 'store'])->name('students.store');
            Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
            Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
            Route::post('/students/{student}/guardians', [StudentController::class, 'storeGuardian'])->name('students.guardians.store');
            Route::post('/students/{student}/addresses', [StudentController::class, 'storeAddress'])->name('students.addresses.store');
            Route::post('/students/{student}/identifiers', [StudentController::class, 'storeIdentifier'])->name('students.identifiers.store');
            Route::post('/students/{student}/previous-education', [StudentController::class, 'storePreviousEducation'])->name('students.previous-education.store');
            Route::post('/students/{student}/medical-records', [StudentController::class, 'storeMedicalRecord'])->name('students.medical-records.store');
            Route::post('/students/{student}/transfers', [StudentController::class, 'storeTransfer'])->name('students.transfers.store');
            Route::post('/students/{student}/transfers/{transfer}', [StudentController::class, 'updateTransfer'])->name('students.transfers.update');
            Route::post('/students/{student}/portal-account', [StudentController::class, 'provisionAccount'])->name('students.portal-account.store');
            Route::post('/students/{student}/guardians/{guardian}/portal-account', [StudentController::class, 'provisionGuardianAccount'])->name('students.guardians.portal-account.store');
            Route::post('/students/{student}/documents', [StudentController::class, 'storeDocument'])->name('students.documents.store');
            Route::post('/students/{student}/documents/{document}/verify', [StudentController::class, 'verifyDocument'])->name('students.documents.verify');
            Route::post('/students/{student}/documents/{document}/unverify', [StudentController::class, 'unverifyDocument'])->name('students.documents.unverify');
        });
        Route::middleware('permission:students.view')->group(function () {
            Route::get('/students', [StudentController::class, 'index'])->name('students.index');
            Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
            Route::get('/enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
            Route::get('/student-documents/{document}/download', [FileDownloadController::class, 'studentDocument'])->name('student-documents.download');
        });
        Route::middleware('permission:enrollments.manage')->group(function () {
            Route::get('/enrollments/create', [EnrollmentController::class, 'create'])->name('enrollments.create');
            Route::post('/enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
            Route::get('/enrollments/{enrollment}/edit', [EnrollmentController::class, 'edit'])->name('enrollments.edit');
            Route::put('/enrollments/{enrollment}', [EnrollmentController::class, 'update'])->name('enrollments.update');
            Route::post('/enrollments/{enrollment}/subjects', [EnrollmentController::class, 'syncSubjects'])->name('enrollments.subjects.sync');
        });
        Route::middleware('permission:enrollments.view')->group(function () {
            Route::get('/course-registrations', [\App\Http\Controllers\Admin\CourseRegistrationController::class, 'index'])->name('course-registrations.index');
            Route::get('/course-registrations/create', [\App\Http\Controllers\Admin\CourseRegistrationController::class, 'create'])->name('course-registrations.create');
        });
        Route::middleware('permission:enrollments.manage')->group(function () {
            Route::post('/course-registrations', [\App\Http\Controllers\Admin\CourseRegistrationController::class, 'store'])->name('course-registrations.store');
            Route::post('/course-registrations/{courseRegistration}/status', [\App\Http\Controllers\Admin\CourseRegistrationController::class, 'updateStatus'])->name('course-registrations.status');
        });

        // Year-end promotions.
        Route::middleware('permission:enrollments.view')->group(function () {
            Route::get('/promotions', [\App\Http\Controllers\Admin\PromotionController::class, 'index'])->name('promotions.index');
        });
        Route::middleware('permission:enrollments.manage')->group(function () {
            Route::post('/promotions/run', [\App\Http\Controllers\Admin\PromotionController::class, 'run'])->name('promotions.run');
        });

        // Admissions (Phase 4)
        Route::middleware('permission:admissions.manage')->group(function () {
            Route::get('/admission-sessions/create', [AdmissionSessionController::class, 'create'])->name('admission-sessions.create');
            Route::post('/admission-sessions', [AdmissionSessionController::class, 'store'])->name('admission-sessions.store');
            Route::get('/admission-sessions/{admissionSession}/edit', [AdmissionSessionController::class, 'edit'])->name('admission-sessions.edit');
            Route::put('/admission-sessions/{admissionSession}', [AdmissionSessionController::class, 'update'])->name('admission-sessions.update');
            Route::post('/admission-sessions/{admissionSession}/circulars', [AdmissionSessionController::class, 'storeCircular'])->name('admission-sessions.circulars.store');
            Route::post('/admission-sessions/{admissionSession}/circulars/{circular}/status', [AdmissionSessionController::class, 'updateCircularStatus'])->name('admission-sessions.circulars.status');
            Route::post('/admission-sessions/{admissionSession}/test-schedules', [AdmissionSessionController::class, 'storeTestSchedule'])->name('admission-sessions.test-schedules.store');
            Route::post('/admission-sessions/{admissionSession}/merit-lists', [AdmissionSessionController::class, 'storeMeritList'])->name('admission-sessions.merit-lists.store');
            Route::post('/admission-sessions/{admissionSession}/merit-lists/{meritList}/generate', [AdmissionSessionController::class, 'generateMeritList'])->name('admission-sessions.merit-lists.generate');
            Route::post('/admission-applications', [AdmissionApplicationController::class, 'store'])->name('admission-applications.store');
            Route::post('/admission-applications/{admissionApplication}/status', [AdmissionApplicationController::class, 'updateStatus'])->name('admission-applications.status');
            Route::post('/admission-applications/{admissionApplication}/reviews', [AdmissionApplicationController::class, 'storeReview'])->name('admission-applications.reviews.store');
            Route::post('/admission-applications/{admissionApplication}/test-results', [AdmissionApplicationController::class, 'storeTestResult'])->name('admission-applications.test-results.store');
            Route::post('/admission-applications/{admissionApplication}/interviews', [AdmissionApplicationController::class, 'storeInterview'])->name('admission-applications.interviews.store');
            Route::post('/admission-applications/{admissionApplication}/offers', [AdmissionApplicationController::class, 'storeOffer'])->name('admission-applications.offers.store');
            Route::post('/admission-applications/{admissionApplication}/offers/{offer}/respond', [AdmissionApplicationController::class, 'respondOffer'])->name('admission-applications.offers.respond');
            Route::post('/admission-applications/{admissionApplication}/waitlist', [AdmissionApplicationController::class, 'storeWaitlist'])->name('admission-applications.waitlist.store');
            Route::post('/admission-applications/{admissionApplication}/convert', [AdmissionApplicationController::class, 'convertToStudent'])->name('admission-applications.convert');
        });
        Route::middleware('permission:admissions.view')->group(function () {
            Route::get('/admission-sessions', [AdmissionSessionController::class, 'index'])->name('admission-sessions.index');
            Route::get('/admission-sessions/{admissionSession}', [AdmissionSessionController::class, 'show'])->name('admission-sessions.show');
            Route::get('/admission-sessions/{admissionSession}/merit-lists/{meritList}', [AdmissionSessionController::class, 'showMeritList'])->name('admission-sessions.merit-lists.show');
            Route::get('/admission-applications', [AdmissionApplicationController::class, 'index'])->name('admission-applications.index');
            Route::get('/admission-applications/{admissionApplication}', [AdmissionApplicationController::class, 'show'])->name('admission-applications.show');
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

        // Employees & teaching assignments (Phase 5)
        Route::middleware('permission:employees.view')->group(function () {
            Route::get('/designations', [DesignationController::class, 'index'])->name('designations.index');
            Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        });
        Route::middleware('permission:employees.manage')->group(function () {
            Route::get('/designations/create', [DesignationController::class, 'create'])->name('designations.create');
            Route::post('/designations', [DesignationController::class, 'store'])->name('designations.store');
            Route::get('/designations/{designation}/edit', [DesignationController::class, 'edit'])->name('designations.edit');
            Route::put('/designations/{designation}', [DesignationController::class, 'update'])->name('designations.update');

            Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
            Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
            Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
            Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        });
        Route::middleware('permission:employees.view')->group(function () {
            Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
            Route::get('/employee-documents/{document}/download', [FileDownloadController::class, 'employeeDocument'])->name('employee-documents.download');
        });

        Route::middleware('permission:teaching.manage')->group(function () {
            Route::get('/teacher-assignments/create', [TeacherAssignmentController::class, 'create'])->name('teacher-assignments.create');
            Route::post('/teacher-assignments', [TeacherAssignmentController::class, 'store'])->name('teacher-assignments.store');
            Route::get('/teacher-assignments/{teacherAssignment}/edit', [TeacherAssignmentController::class, 'edit'])->name('teacher-assignments.edit');
            Route::put('/teacher-assignments/{teacherAssignment}', [TeacherAssignmentController::class, 'update'])->name('teacher-assignments.update');
            Route::delete('/teacher-assignments/{teacherAssignment}', [TeacherAssignmentController::class, 'destroy'])->name('teacher-assignments.destroy');
            Route::post('/teacher-assignments/{teacherAssignment}/lesson-plans', [TeacherAssignmentController::class, 'storeLessonPlan'])->name('teacher-assignments.lesson-plans.store');
            Route::delete('/teacher-assignments/{teacherAssignment}/lesson-plans/{lessonPlan}', [TeacherAssignmentController::class, 'destroyLessonPlan'])->name('teacher-assignments.lesson-plans.destroy');
            Route::post('/teacher-assignments/{teacherAssignment}/materials', [TeacherAssignmentController::class, 'storeMaterial'])->name('teacher-assignments.materials.store');
            Route::delete('/teacher-assignments/{teacherAssignment}/materials/{teachingMaterial}', [TeacherAssignmentController::class, 'destroyMaterial'])->name('teacher-assignments.materials.destroy');

            Route::get('/homework/create', [HomeworkController::class, 'create'])->name('homework.create');
            Route::post('/homework', [HomeworkController::class, 'store'])->name('homework.store');
            Route::get('/homework/{homework}/edit', [HomeworkController::class, 'edit'])->name('homework.edit');
            Route::put('/homework/{homework}', [HomeworkController::class, 'update'])->name('homework.update');
            Route::delete('/homework/{homework}', [HomeworkController::class, 'destroy'])->name('homework.destroy');

            Route::get('/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
            Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
            Route::get('/assignments/{assignment}/edit', [AssignmentController::class, 'edit'])->name('assignments.edit');
            Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
            Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
            Route::post('/assignments/{assignment}/submissions', [AssignmentController::class, 'storeSubmission'])->name('assignments.submissions.store');
            Route::post('/assignments/{assignment}/submissions/{submission}/grade', [AssignmentController::class, 'grade'])->name('assignments.submissions.grade');
        });
        Route::middleware('permission:teaching.view')->group(function () {
            Route::get('/teacher-assignments', [TeacherAssignmentController::class, 'index'])->name('teacher-assignments.index');
            Route::get('/teacher-assignments/{teacherAssignment}', [TeacherAssignmentController::class, 'show'])->name('teacher-assignments.show');
            Route::get('/homework', [HomeworkController::class, 'index'])->name('homework.index');
            Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
            Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
        });

        // Class routines / timetable (Phase 5). Manage routes register first so
        // /create is not captured by the {classRoutine} wildcard.
        Route::middleware('permission:teaching.manage')->group(function () {
            Route::get('/routines/create', [ClassRoutineController::class, 'create'])->name('routines.create');
            Route::post('/routines', [ClassRoutineController::class, 'store'])->name('routines.store');
            Route::get('/routines/{classRoutine}/edit', [ClassRoutineController::class, 'edit'])->name('routines.edit');
            Route::put('/routines/{classRoutine}', [ClassRoutineController::class, 'update'])->name('routines.update');
            Route::post('/routines/{classRoutine}/periods', [ClassRoutineController::class, 'storePeriod'])->name('routines.periods.store');
            Route::delete('/routines/{classRoutine}/periods/{routinePeriod}', [ClassRoutineController::class, 'destroyPeriod'])->name('routines.periods.destroy');
        });
        Route::middleware('permission:teaching.view')->group(function () {
            Route::get('/routines', [ClassRoutineController::class, 'index'])->name('routines.index');
            Route::get('/routines/{classRoutine}', [ClassRoutineController::class, 'show'])->name('routines.show');
        });

        // Leave management (Phase 5)
        Route::middleware('permission:leave.apply')->group(function () {
            Route::get('/leave-applications/create', [LeaveApplicationController::class, 'create'])->name('leave-applications.create');
            Route::post('/leave-applications', [LeaveApplicationController::class, 'store'])->name('leave-applications.store');
        });
        Route::middleware('permission:leave.view')->group(function () {
            Route::get('/leave-types', [LeaveTypeController::class, 'index'])->name('leave-types.index');
            Route::get('/leave-applications', [LeaveApplicationController::class, 'index'])->name('leave-applications.index');
            Route::get('/leave-applications/{leaveApplication}', [LeaveApplicationController::class, 'show'])->name('leave-applications.show');
        });
        Route::middleware('permission:leave.manage')->group(function () {
            Route::get('/leave-types/create', [LeaveTypeController::class, 'create'])->name('leave-types.create');
            Route::post('/leave-types', [LeaveTypeController::class, 'store'])->name('leave-types.store');
            Route::get('/leave-types/{leaveType}/edit', [LeaveTypeController::class, 'edit'])->name('leave-types.edit');
            Route::put('/leave-types/{leaveType}', [LeaveTypeController::class, 'update'])->name('leave-types.update');
        });
        Route::middleware('permission:leave.approve')->group(function () {
            Route::post('/leave-applications/{leaveApplication}/decide', [LeaveApplicationController::class, 'decide'])->name('leave-applications.decide');
        });
