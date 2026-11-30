<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AdmissionApplicationController;
use App\Http\Controllers\Admin\AdmissionSessionController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AssessmentSchemeController;
use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\HomeworkController;
use App\Http\Controllers\Admin\AttendanceCorrectionController;
use App\Http\Controllers\Admin\AttendanceDeviceController;
use App\Http\Controllers\Admin\EmployeeAttendanceController;
use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Admin\CampusController;
use App\Http\Controllers\Admin\ClassRoutineController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\FeeAssignmentController;
use App\Http\Controllers\Admin\FeeStructureController;
use App\Http\Controllers\Admin\FeeTypeController;
use App\Http\Controllers\Admin\FinanceOpsController;
use App\Http\Controllers\Admin\FinanceReportController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\JournalController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\ScholarshipController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\RegisterController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SalaryStructureController;
use App\Http\Controllers\Admin\EmployeeHrController;
use App\Http\Controllers\Admin\DesignationController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\ExaminationSessionController;
use App\Http\Controllers\Admin\MarkEntryController;
use App\Http\Controllers\Admin\ResultController;
use App\Http\Controllers\Admin\ResultCorrectionController;
use App\Http\Controllers\Admin\SemesterResultController;
use App\Http\Controllers\Admin\FacultyController;
use App\Http\Controllers\Admin\GradingScaleController;
use App\Http\Controllers\Admin\LeaveApplicationController;
use App\Http\Controllers\Admin\LeaveTypeController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\PolicyController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\FileDownloadController;
use App\Http\Controllers\Admin\WebhookEndpointController;
use App\Http\Controllers\Admin\InternalEventController;
use App\Http\Controllers\Admin\MessagingController;
use App\Http\Controllers\Admin\NoticeController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\HostelOpsController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TransportAllocationController;
use App\Http\Controllers\Admin\TransportRouteController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Admin\AttendanceSessionController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\BookIssueController;
use App\Http\Controllers\Admin\BookReservationController;
use App\Http\Controllers\Admin\LibraryFineController;
use App\Http\Controllers\Admin\LibraryMastersController;
use App\Http\Controllers\Admin\LibraryMembershipController;
use App\Http\Controllers\Admin\HostelAllocationController;
use App\Http\Controllers\Admin\HostelController;
use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\GoodsReceiptController;
use App\Http\Controllers\Admin\InventoryItemController;
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\PurchaseRequestController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\TeacherAssignmentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Public\AnnouncementController as PublicAnnouncementController;
use App\Http\Controllers\Public\CampusController as PublicCampusController;
use App\Http\Controllers\Public\PageController as PublicPageController;
use App\Http\Controllers\Public\ProgramController as PublicProgramController;
use App\Http\Controllers\Public\SiteController;
use Illuminate\Support\Facades\Route;

// robots.txt — dynamic so Sitemap URL follows APP_URL.
Route::get('/robots.txt', [SiteController::class, 'robots'])->name('public.robots');

// ---------- Public website (no auth required) ----------
Route::middleware('locale')->group(function () {
    Route::get('/', [SiteController::class, 'home'])->name('public.home');
    Route::get('/about', [SiteController::class, 'about'])->name('public.about');
    Route::get('/programs', [PublicProgramController::class, 'index'])->name('public.programs.index');
    Route::get('/programs/{program}', [PublicProgramController::class, 'show'])->name('public.programs.show');
    Route::get('/campuses', [PublicCampusController::class, 'index'])->name('public.campuses.index');
    Route::get('/campuses/{campus}', [PublicCampusController::class, 'show'])->name('public.campuses.show');
    Route::get('/announcements', [PublicAnnouncementController::class, 'index'])->name('public.announcements.index');
    Route::get('/announcements/{announcement}', [PublicAnnouncementController::class, 'show'])->name('public.announcements.show');
    Route::get('/contact', [SiteController::class, 'contact'])->name('public.contact');
    Route::get('/access', [SiteController::class, 'access'])->name('public.access');
    Route::get('/pages/{page}', [PublicPageController::class, 'show'])->name('public.pages.show');
    Route::get('/media/{media}', [\App\Http\Controllers\Public\MediaController::class, 'show'])->name('public.media.show');
    Route::get('/admissions/inquire', [\App\Http\Controllers\Public\InquiryController::class, 'inquire'])->name('public.admissions.inquire');
    Route::post('/admissions/inquire', [\App\Http\Controllers\Public\InquiryController::class, 'store'])
        ->middleware('throttle:10,1')->name('public.admissions.inquire.store');
    Route::get('/admissions/visit', [\App\Http\Controllers\Public\InquiryController::class, 'visit'])->name('public.admissions.visit');
    Route::get('/verify-document/{token}', [\App\Http\Controllers\DocumentVerifyController::class, 'show'])->name('public.documents.verify');
    Route::get('/faqs', [\App\Http\Controllers\Public\ContentController::class, 'faqs'])->name('public.faqs');
    Route::get('/gallery', [\App\Http\Controllers\Public\ContentController::class, 'gallery'])->name('public.gallery.index');
    Route::get('/gallery/{gallery}', [\App\Http\Controllers\Public\ContentController::class, 'galleryShow'])->name('public.gallery.show');
    Route::get('/resources', [\App\Http\Controllers\Public\ContentController::class, 'resources'])->name('public.resources');
    Route::get('/events', [\App\Http\Controllers\Public\ContentController::class, 'events'])->name('public.events.index');
    Route::get('/events/{event}', [\App\Http\Controllers\Public\ContentController::class, 'eventShow'])->name('public.events.show');
    Route::get('/resources/{document}/download', [\App\Http\Controllers\Public\ContentController::class, 'download'])->name('public.resources.download');
    Route::post('/admissions/visit', [\App\Http\Controllers\Public\InquiryController::class, 'visitStore'])
        ->middleware('throttle:10,1')->name('public.admissions.visit.store');
    Route::post('/contact', [SiteController::class, 'contactStore'])
        ->middleware('throttle:10,1')
        ->name('public.contact.store');
    Route::get('/sitemap.xml', [\App\Http\Controllers\Public\SitemapController::class, 'index'])->name('public.sitemap');
    Route::get('/locale/{locale}', [SiteController::class, 'switchLocale'])
        ->name('locale.switch');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'create'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])
        ->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('password.update.reset');

    // Second-factor OTP step during login (pending session only).
    Route::get('/otp/verify', [\App\Http\Controllers\Auth\OtpController::class, 'create'])
        ->name('otp.verify');
    Route::post('/otp/verify', [\App\Http\Controllers\Auth\OtpController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('otp.verify.store');
    Route::post('/otp/resend', [\App\Http\Controllers\Auth\OtpController::class, 'resend'])
        ->middleware('throttle:10,1')
        ->name('otp.resend');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// ---------- Payment gateway callbacks (public; verified server-side) ----------
Route::match(['get', 'post'], '/payments/callback/{gateway}', [\App\Http\Controllers\Payment\PaymentCallbackController::class, 'handle'])
    ->middleware('throttle:60,1')
    ->name('payments.callback');

Route::middleware(['auth', 'password.changed', 'portal.context', 'session.active'])->group(function () {
    Route::get('/change-password', [PasswordController::class, 'edit'])
        ->name('password.change');
    Route::put('/change-password', [PasswordController::class, 'update'])
        ->name('password.update');

    Route::get('/security', [\App\Http\Controllers\Auth\SecurityController::class, 'edit'])
        ->name('security.edit');
    Route::put('/security', [\App\Http\Controllers\Auth\SecurityController::class, 'update'])
        ->name('security.update');

    // Online payments (invoice checkout via configured gateways).
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/gateways', [\App\Http\Controllers\Payment\PaymentApiController::class, 'gateways'])->name('gateways');
        Route::post('/initiate', [\App\Http\Controllers\Payment\PaymentApiController::class, 'initiate'])
            ->middleware('throttle:20,1')->name('initiate');
        Route::get('/status/{transaction}', [\App\Http\Controllers\Payment\PaymentApiController::class, 'status'])->name('status');
        Route::post('/verify', [\App\Http\Controllers\Payment\PaymentApiController::class, 'verify'])->name('verify');
        Route::get('/result/{transaction}', [\App\Http\Controllers\Payment\PaymentResultController::class, 'show'])->name('result');
        Route::get('/checkout/{invoice}', [\App\Http\Controllers\Payment\PaymentCheckoutController::class, 'show'])->name('checkout');
        Route::post('/checkout/{invoice}', [\App\Http\Controllers\Payment\PaymentCheckoutController::class, 'store'])->name('checkout.store');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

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

    // Portal workspace switching (role/campus context).
    Route::get('/portal', [PortalController::class, 'select'])->name('portal.select');
    Route::post('/portal/switch', [PortalController::class, 'switch'])->name('portal.switch');
    Route::post('/portal/campus', [PortalController::class, 'switchCampus'])->name('portal.campus');

    Route::redirect('/admin', '/admin/dashboard');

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

        Route::middleware('permission:users.manage')->group(function () {
            Route::post('/users/{user}/sessions/revoke-all', [UserController::class, 'revokeAllSessions'])->name('users.sessions.revoke-all');
            Route::post('/users/{user}/sessions/{session}/revoke', [UserController::class, 'revokeSession'])->name('users.sessions.revoke');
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

        // Finance: fees, invoices, payments (Phase 6). Manage routes first so
        // /create paths are not captured by wildcards.
        Route::middleware('permission:fees.manage')->group(function () {
            Route::post('/fee-types/categories', [FeeTypeController::class, 'storeCategory'])->name('fee-types.categories.store');
            Route::delete('/fee-types/categories/{feeCategory}', [FeeTypeController::class, 'destroyCategory'])->name('fee-types.categories.destroy');
            Route::post('/fee-types', [FeeTypeController::class, 'storeType'])->name('fee-types.store');
            Route::put('/fee-types/{feeType}', [FeeTypeController::class, 'updateType'])->name('fee-types.update');
            Route::delete('/fee-types/{feeType}', [FeeTypeController::class, 'destroyType'])->name('fee-types.destroy');

            Route::get('/fee-structures/create', [FeeStructureController::class, 'create'])->name('fee-structures.create');
            Route::post('/fee-structures', [FeeStructureController::class, 'store'])->name('fee-structures.store');
            Route::get('/fee-structures/{feeStructure}/edit', [FeeStructureController::class, 'edit'])->name('fee-structures.edit');
            Route::put('/fee-structures/{feeStructure}', [FeeStructureController::class, 'update'])->name('fee-structures.update');
            Route::delete('/fee-structures/{feeStructure}', [FeeStructureController::class, 'destroy'])->name('fee-structures.destroy');

            Route::post('/fee-assignments', [FeeAssignmentController::class, 'store'])->name('fee-assignments.store');
            Route::delete('/fee-assignments/{studentFeeAssignment}', [FeeAssignmentController::class, 'destroy'])->name('fee-assignments.destroy');
            Route::post('/fee-adjustments', [FeeAssignmentController::class, 'storeAdjustment'])->name('fee-adjustments.store');

            Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
            Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
            Route::post('/invoices/{invoice}/issue', [InvoiceController::class, 'issue'])->name('invoices.issue');
            Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
            Route::post('/invoices/{invoice}/late-fee', [InvoiceController::class, 'lateFee'])->name('invoices.late-fee');

            Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
            Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
        });
        Route::middleware('permission:fees.view')->group(function () {
            Route::get('/fee-types', [FeeTypeController::class, 'index'])->name('fee-types.index');
            Route::get('/fee-structures', [FeeStructureController::class, 'index'])->name('fee-structures.index');
            Route::get('/fee-assignments', [FeeAssignmentController::class, 'index'])->name('fee-assignments.index');
        });
        Route::middleware('permission:invoices.view')->group(function () {
            Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        });
        Route::middleware('permission:payments.view')->group(function () {
            Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        });
        Route::middleware('permission:accounts.view')->group(function () {
            Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
            Route::get('/journals/{journalEntry}', [JournalController::class, 'show'])->name('journals.show');
            Route::get('/reports/trial-balance', [FinanceReportController::class, 'trialBalance'])->name('reports.trial-balance');
            Route::get('/reports/ledger', [FinanceReportController::class, 'ledger'])->name('reports.ledger');
            Route::get('/reports/cashbook', [FinanceReportController::class, 'cashbook'])->name('reports.cashbook');
            Route::get('/accounts', [FinanceOpsController::class, 'accounts'])->name('accounts.index');
            Route::get('/expenses', [FinanceOpsController::class, 'expenses'])->name('expenses.index');
            Route::get('/income', [FinanceOpsController::class, 'income'])->name('income.index');
        });
        Route::middleware('permission:accounts.manage')->group(function () {
            Route::post('/accounts', [FinanceOpsController::class, 'storeAccount'])->name('accounts.store');
            Route::post('/expenses', [FinanceOpsController::class, 'storeExpense'])->name('expenses.store');
            Route::post('/expense-categories', [FinanceOpsController::class, 'storeExpenseCategory'])->name('expense-categories.store');
            Route::delete('/expense-categories/{expenseCategory}', [FinanceOpsController::class, 'destroyExpenseCategory'])->name('expense-categories.destroy');
            Route::post('/expenses/{expense}/decide', [FinanceOpsController::class, 'decideExpense'])->name('expenses.decide');
            Route::post('/expenses/{expense}/pay', [FinanceOpsController::class, 'payExpense'])->name('expenses.pay');
            Route::post('/income', [FinanceOpsController::class, 'storeIncome'])->name('income.store');
        });
        Route::middleware('permission:fees.manage')->group(function () {
            Route::post('/scholarships', [ScholarshipController::class, 'store'])->name('scholarships.store');
            Route::put('/scholarships/{scholarship}', [ScholarshipController::class, 'update'])->name('scholarships.update');
            Route::delete('/scholarships/{scholarship}', [ScholarshipController::class, 'destroy'])->name('scholarships.destroy');
            Route::post('/scholarship-applications', [ScholarshipController::class, 'storeApplication'])->name('scholarship-applications.store');
            Route::post('/scholarship-applications/{application}/decide', [ScholarshipController::class, 'decideApplication'])->name('scholarship-applications.decide');
            Route::post('/student-scholarships', [ScholarshipController::class, 'storeAward'])->name('student-scholarships.store');
            Route::delete('/student-scholarships/{studentScholarship}', [ScholarshipController::class, 'destroyAward'])->name('student-scholarships.destroy');
            Route::post('/discount-rules', [ScholarshipController::class, 'storeRule'])->name('discount-rules.store');
            Route::delete('/discount-rules/{discountRule}', [ScholarshipController::class, 'destroyRule'])->name('discount-rules.destroy');
        });
        Route::middleware('permission:fees.view')->group(function () {
            Route::get('/scholarships', [ScholarshipController::class, 'index'])->name('scholarships.index');
        });
        Route::middleware('permission:payroll.view')->group(function () {
            Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
            Route::get('/payroll/{payrollRun}', [PayrollController::class, 'show'])->name('payroll.show');
        });
        Route::middleware('permission:payroll.manage')->group(function () {
            Route::post('/payroll/periods', [PayrollController::class, 'storePeriod'])->name('payroll.periods.store');
            Route::post('/payroll/periods/{payrollPeriod}/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
            Route::post('/payroll/{payrollRun}/recalculate', [PayrollController::class, 'recalculate'])->name('payroll.recalculate');
            Route::post('/payroll/{payrollRun}/approve', [PayrollController::class, 'approve'])->name('payroll.approve');
            Route::post('/payroll/{payrollRun}/pay', [PayrollController::class, 'pay'])->name('payroll.pay');

            Route::get('/salary-structures', [SalaryStructureController::class, 'index'])->name('salary-structures.index');
            Route::get('/salary-structures/create', [SalaryStructureController::class, 'create'])->name('salary-structures.create');
            Route::post('/salary-structures', [SalaryStructureController::class, 'store'])->name('salary-structures.store');
            Route::get('/salary-structures/{salaryStructure}/edit', [SalaryStructureController::class, 'edit'])->name('salary-structures.edit');
            Route::put('/salary-structures/{salaryStructure}', [SalaryStructureController::class, 'update'])->name('salary-structures.update');
            Route::delete('/salary-structures/{salaryStructure}', [SalaryStructureController::class, 'destroy'])->name('salary-structures.destroy');
        });
        Route::middleware('permission:employees.manage')->group(function () {
            Route::post('/employees/{employee}/contracts', [EmployeeHrController::class, 'storeContract'])->name('employees.contracts.store');
            Route::post('/employees/{employee}/salary-assignments', [EmployeeHrController::class, 'storeSalaryAssignment'])->name('employees.salary-assignments.store');
            Route::delete('/employee-salary-assignments/{assignment}', [EmployeeHrController::class, 'destroySalaryAssignment'])->name('employee-salary-assignments.destroy');
            Route::post('/employees/{employee}/documents', [EmployeeHrController::class, 'storeDocument'])->name('employees.documents.store');
            Route::post('/employees/{employee}/clearances', [EmployeeHrController::class, 'storeClearance'])->name('employees.clearances.store');
            Route::post('/employee-clearances/{clearance}/decide', [EmployeeHrController::class, 'decideClearance'])->name('employee-clearances.decide');
            Route::post('/employees/{employee}/leave-balances', [EmployeeHrController::class, 'storeLeaveBalance'])->name('employees.leave-balances.store');
        });
        Route::middleware('permission:payments.view')->group(function () {
            Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
        });
        Route::middleware('permission:payments.refund')->group(function () {
            Route::post('/refunds', [RefundController::class, 'store'])->name('refunds.store');
            Route::post('/refunds/{refund}/decide', [RefundController::class, 'decide'])->name('refunds.decide');
            Route::post('/refunds/{refund}/process', [RefundController::class, 'process'])->name('refunds.process');
        });
        Route::middleware('permission:accounts.view')->group(function () {
            Route::get('/registers', [RegisterController::class, 'index'])->name('registers.index');
            Route::get('/registers/banks/{bankAccount}', [RegisterController::class, 'show'])->name('registers.bank.show');
        });
        Route::middleware('permission:accounts.manage')->group(function () {
            Route::post('/registers/cash', [RegisterController::class, 'storeCash'])->name('registers.cash.store');
            Route::post('/registers/banks', [RegisterController::class, 'storeBank'])->name('registers.banks.store');
            Route::post('/registers/banks/{bankAccount}/transactions', [RegisterController::class, 'storeTransaction'])->name('registers.transactions.store');
            Route::post('/registers/banks/{bankAccount}/reconciliations', [RegisterController::class, 'storeReconciliation'])->name('registers.reconciliations.store');
        });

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

        // Library (Phase 9).
        Route::middleware('permission:library.view')->group(function () {
            Route::get('/books', [BookController::class, 'index'])->name('books.index');
            Route::get('/library-members', [LibraryMembershipController::class, 'index'])->name('library-members.index');
            Route::get('/book-issues', [BookIssueController::class, 'index'])->name('book-issues.index');
            Route::get('/book-reservations', [BookReservationController::class, 'index'])->name('book-reservations.index');
        });
        Route::middleware('permission:library.manage')->group(function () {
            Route::get('/books/create', [BookController::class, 'create'])->name('books.create');
            Route::post('/books', [BookController::class, 'store'])->name('books.store');
            Route::get('/books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');
            Route::put('/books/{book}', [BookController::class, 'update'])->name('books.update');
            Route::delete('/books/{book}', [BookController::class, 'destroy'])->name('books.destroy');
            Route::post('/books/{book}/copies', [BookController::class, 'storeCopy'])->name('books.copies.store');
            Route::put('/books/{book}/copies/{copy}', [BookController::class, 'updateCopy'])->name('books.copies.update');
            Route::delete('/books/{book}/copies/{copy}', [BookController::class, 'destroyCopy'])->name('books.copies.destroy');
            Route::get('/library-members/create', [LibraryMembershipController::class, 'create'])->name('library-members.create');
            Route::post('/library-members', [LibraryMembershipController::class, 'store'])->name('library-members.store');
            Route::get('/library-members/{membership}/edit', [LibraryMembershipController::class, 'edit'])->name('library-members.edit');
            Route::put('/library-members/{membership}', [LibraryMembershipController::class, 'update'])->name('library-members.update');
            Route::get('/library-masters', [LibraryMastersController::class, 'index'])->name('library-masters.index');
            Route::post('/library-masters/branches', [LibraryMastersController::class, 'storeBranch'])->name('library-masters.branches.store');
            Route::delete('/library-branches/{branch}', [LibraryMastersController::class, 'destroyBranch'])->name('library-branches.destroy');
            Route::post('/library-masters/categories', [LibraryMastersController::class, 'storeCategory'])->name('library-masters.categories.store');
            Route::delete('/book-categories/{category}', [LibraryMastersController::class, 'destroyCategory'])->name('book-categories.destroy');
            Route::post('/library-masters/authors', [LibraryMastersController::class, 'storeAuthor'])->name('library-masters.authors.store');
            Route::delete('/book-authors/{author}', [LibraryMastersController::class, 'destroyAuthor'])->name('book-authors.destroy');
            Route::post('/library-masters/publishers', [LibraryMastersController::class, 'storePublisher'])->name('library-masters.publishers.store');
            Route::delete('/book-publishers/{publisher}', [LibraryMastersController::class, 'destroyPublisher'])->name('book-publishers.destroy');
        });
        Route::middleware('permission:library.circulate')->group(function () {
            Route::get('/book-issues/create', [BookIssueController::class, 'create'])->name('book-issues.create');
            Route::post('/book-issues', [BookIssueController::class, 'store'])->name('book-issues.store');
            Route::post('/book-issues/{issue}/return', [BookIssueController::class, 'returnBook'])->name('book-issues.return');
            Route::post('/book-reservations', [BookReservationController::class, 'store'])->name('book-reservations.store');
            Route::post('/book-reservations/{reservation}/cancel', [BookReservationController::class, 'cancel'])->name('book-reservations.cancel');
        });
        Route::middleware('permission:library.fines.manage')->group(function () {
            Route::get('/library-fines', [LibraryFineController::class, 'index'])->name('library-fines.index');
            Route::post('/library-fines', [LibraryFineController::class, 'store'])->name('library-fines.store');
            Route::put('/library-fines/{fine}', [LibraryFineController::class, 'update'])->name('library-fines.update');
        });

        // Transport (Phase 9).
        Route::middleware('permission:transport.view')->group(function () {
            Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
            Route::get('/drivers', [DriverController::class, 'index'])->name('drivers.index');
            Route::get('/transport-routes', [TransportRouteController::class, 'index'])->name('transport-routes.index');
            Route::get('/transport-allocations', [TransportAllocationController::class, 'index'])->name('transport-allocations.index');
        });
        Route::middleware('permission:transport.manage')->group(function () {
            Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
            Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
            Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
            Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
            Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
            Route::get('/drivers/create', [DriverController::class, 'create'])->name('drivers.create');
            Route::post('/drivers', [DriverController::class, 'store'])->name('drivers.store');
            Route::get('/drivers/{driver}/edit', [DriverController::class, 'edit'])->name('drivers.edit');
            Route::put('/drivers/{driver}', [DriverController::class, 'update'])->name('drivers.update');
            Route::delete('/drivers/{driver}', [DriverController::class, 'destroy'])->name('drivers.destroy');
            Route::get('/transport-routes/create', [TransportRouteController::class, 'create'])->name('transport-routes.create');
            Route::post('/transport-routes', [TransportRouteController::class, 'store'])->name('transport-routes.store');
            Route::get('/transport-routes/{transportRoute}/edit', [TransportRouteController::class, 'edit'])->name('transport-routes.edit');
            Route::put('/transport-routes/{transportRoute}', [TransportRouteController::class, 'update'])->name('transport-routes.update');
            Route::delete('/transport-routes/{transportRoute}', [TransportRouteController::class, 'destroy'])->name('transport-routes.destroy');
            Route::post('/transport-routes/{transportRoute}/stops', [TransportRouteController::class, 'storeStop'])->name('transport-routes.stops.store');
            Route::put('/transport-routes/{transportRoute}/stops/{routeStop}', [TransportRouteController::class, 'updateStop'])->name('transport-routes.stops.update');
            Route::delete('/transport-routes/{transportRoute}/stops/{routeStop}', [TransportRouteController::class, 'destroyStop'])->name('transport-routes.stops.destroy');
        });
        Route::middleware('permission:transport.assign')->group(function () {
            Route::post('/transport-allocations', [TransportAllocationController::class, 'store'])->name('transport-allocations.store');
            Route::put('/transport-allocations/{allocation}', [TransportAllocationController::class, 'update'])->name('transport-allocations.update');
            Route::delete('/transport-allocations/{allocation}', [TransportAllocationController::class, 'destroy'])->name('transport-allocations.destroy');
        });

        Route::middleware('permission:hostel.view')->group(function () {
            Route::get('/hostels', [HostelController::class, 'index'])->name('hostels.index');
            Route::get('/hostels/create', [HostelController::class, 'create'])->name('hostels.create');
            Route::get('/hostels/{hostel}', [HostelController::class, 'show'])->name('hostels.show');
            Route::get('/hostel-allocations', [HostelAllocationController::class, 'index'])->name('hostel-allocations.index');
            Route::get('/hostel-services/visitors', [HostelOpsController::class, 'visitors'])->name('hostel-ops.visitors');
            Route::get('/hostel-services/attendance', [HostelOpsController::class, 'attendance'])->name('hostel-ops.attendance');
            Route::get('/hostel-services/complaints', [HostelOpsController::class, 'complaints'])->name('hostel-ops.complaints');
        });
        Route::middleware('permission:hostel.manage')->group(function () {
            Route::post('/hostels', [HostelController::class, 'store'])->name('hostels.store');
            Route::get('/hostels/{hostel}/edit', [HostelController::class, 'edit'])->name('hostels.edit');
            Route::put('/hostels/{hostel}', [HostelController::class, 'update'])->name('hostels.update');
            Route::delete('/hostels/{hostel}', [HostelController::class, 'destroy'])->name('hostels.destroy');
            Route::post('/hostels/{hostel}/buildings', [HostelController::class, 'storeBuilding'])->name('hostels.buildings.store');
            Route::post('/hostels/{hostel}/rooms', [HostelController::class, 'storeRoom'])->name('hostels.rooms.store');
            Route::post('/hostels/{hostel}/beds', [HostelController::class, 'storeBed'])->name('hostels.beds.store');
        });
        Route::middleware('permission:hostel.allocate')->group(function () {
            Route::post('/hostel-allocations', [HostelAllocationController::class, 'store'])->name('hostel-allocations.store');
            Route::put('/hostel-allocations/{allocation}', [HostelAllocationController::class, 'update'])->name('hostel-allocations.update');
            Route::delete('/hostel-allocations/{allocation}', [HostelAllocationController::class, 'destroy'])->name('hostel-allocations.destroy');
        });
        Route::middleware('permission:hostel.services')->group(function () {
            Route::post('/hostel-services/visitors', [HostelOpsController::class, 'storeVisitor'])->name('hostel-ops.visitors.store');
            Route::post('/hostel-services/visitors/{visitor}/checkout', [HostelOpsController::class, 'checkoutVisitor'])->name('hostel-ops.visitors.checkout');
            Route::post('/hostel-services/attendance', [HostelOpsController::class, 'storeAttendance'])->name('hostel-ops.attendance.store');
            Route::post('/hostel-services/complaints', [HostelOpsController::class, 'storeComplaint'])->name('hostel-ops.complaints.store');
            Route::post('/hostel-services/complaints/{complaint}/decide', [HostelOpsController::class, 'decideComplaint'])->name('hostel-ops.complaints.decide');
        });

        Route::middleware('permission:notices.view')->group(function () {
            Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
            Route::get('/notices/create', [NoticeController::class, 'create'])->name('notices.create');
            Route::get('/notices/{notice}/edit', [NoticeController::class, 'edit'])->name('notices.edit');
        });
        Route::middleware('permission:notices.manage')->group(function () {
            Route::post('/notices', [NoticeController::class, 'store'])->name('notices.store');
            Route::put('/notices/{notice}', [NoticeController::class, 'update'])->name('notices.update');
            Route::post('/notices/{notice}/publish', [NoticeController::class, 'publish'])->name('notices.publish');
            Route::post('/notices/{notice}/archive', [NoticeController::class, 'archive'])->name('notices.archive');
            Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->name('notices.destroy');
        });
        Route::middleware('permission:notifications.view')->group(function () {
            Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        });
        Route::middleware('permission:notifications.manage')->group(function () {
            Route::post('/notifications/templates', [NotificationController::class, 'storeTemplate'])->name('notifications.templates.store');
        });
        Route::middleware('permission:messaging.view')->group(function () {
            Route::get('/inbox', [MessagingController::class, 'index'])->name('inbox.index');
            Route::get('/inbox/{thread}', [MessagingController::class, 'show'])->name('inbox.show');
        });
        Route::middleware('permission:messaging.send')->group(function () {
            Route::post('/inbox', [MessagingController::class, 'store'])->name('inbox.store');
            Route::post('/inbox/{thread}/reply', [MessagingController::class, 'reply'])->name('inbox.reply');
        });
        Route::middleware('permission:events.view')->group(function () {
            Route::get('/internal-events', [InternalEventController::class, 'index'])->name('internal-events.index');
            Route::get('/internal-events/{event}', [InternalEventController::class, 'show'])->name('internal-events.show');
        });
        Route::middleware('permission:events.manage')->group(function () {
            Route::get('/internal-events/create', [InternalEventController::class, 'create'])->name('internal-events.create');
            Route::post('/internal-events', [InternalEventController::class, 'store'])->name('internal-events.store');
            Route::get('/internal-events/{event}/edit', [InternalEventController::class, 'edit'])->name('internal-events.edit');
            Route::put('/internal-events/{event}', [InternalEventController::class, 'update'])->name('internal-events.update');
            Route::post('/internal-events/{event}/publish', [InternalEventController::class, 'publish'])->name('internal-events.publish');
            Route::post('/internal-events/{event}/cancel', [InternalEventController::class, 'cancel'])->name('internal-events.cancel');
            Route::delete('/internal-events/{event}', [InternalEventController::class, 'destroy'])->name('internal-events.destroy');
            Route::post('/internal-events/{event}/registrations', [InternalEventController::class, 'storeRegistration'])->name('internal-events.registrations.store');
            Route::put('/internal-events/registrations/{registration}', [InternalEventController::class, 'updateRegistration'])->name('internal-events.registrations.update');
        });
        Route::middleware('permission:documents.view')->group(function () {
            Route::get('/issued-documents', [DocumentController::class, 'index'])->name('issued-documents.index');
        });
        Route::middleware('permission:documents.manage')->group(function () {
            Route::post('/issued-documents/templates', [DocumentController::class, 'storeTemplate'])->name('issued-documents.templates.store');
            Route::post('/issued-documents', [DocumentController::class, 'store'])->name('issued-documents.store');
            Route::post('/issued-documents/{issuedDocument}/revoke', [DocumentController::class, 'revoke'])->name('issued-documents.revoke');
        });
        Route::middleware('permission:integrations.manage')->group(function () {
            Route::get('/webhooks', [WebhookEndpointController::class, 'index'])->name('webhooks.index');
            Route::get('/webhooks/create', [WebhookEndpointController::class, 'create'])->name('webhooks.create');
            Route::post('/webhooks', [WebhookEndpointController::class, 'store'])->name('webhooks.store');
            Route::get('/webhooks/{endpoint}/edit', [WebhookEndpointController::class, 'edit'])->name('webhooks.edit');
            Route::put('/webhooks/{endpoint}', [WebhookEndpointController::class, 'update'])->name('webhooks.update');
            Route::delete('/webhooks/{endpoint}', [WebhookEndpointController::class, 'destroy'])->name('webhooks.destroy');

            // Payment gateways + SMS providers.
            Route::get('/payment-gateways', [\App\Http\Controllers\Admin\PaymentGatewayAdminController::class, 'index'])->name('payment-gateways.index');
            Route::post('/payment-gateways/{gateway}/toggle', [\App\Http\Controllers\Admin\PaymentGatewayAdminController::class, 'toggle'])->name('payment-gateways.toggle');
            Route::post('/payment-transactions/{transaction}/verify', [\App\Http\Controllers\Admin\PaymentGatewayAdminController::class, 'verify'])->name('payment-transactions.verify');
            Route::post('/payment-transactions/{transaction}/cancel', [\App\Http\Controllers\Admin\PaymentGatewayAdminController::class, 'cancel'])->name('payment-transactions.cancel');
            Route::post('/payment-transactions/{transaction}/refund', [\App\Http\Controllers\Admin\PaymentGatewayAdminController::class, 'refund'])->name('payment-transactions.refund');
            Route::get('/sms', [\App\Http\Controllers\Admin\SmsAdminController::class, 'index'])->name('sms.index');
            Route::post('/sms/test', [\App\Http\Controllers\Admin\SmsAdminController::class, 'sendTest'])->name('sms.test');
        });
        Route::middleware('permission:reports.view')->group(function () {
            Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        });
        Route::middleware('permission:reports.view')->group(function () {
            Route::get('/reports/catalog', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/{key}', [ReportController::class, 'show'])->name('reports.show');
            Route::get('/reports/{key}/export', [ReportController::class, 'export'])->name('reports.export');
        });
        Route::middleware('permission:reports.schedule')->group(function () {
            Route::post('/reports/schedules', [ReportController::class, 'storeSchedule'])->name('reports.schedules.store');
            Route::delete('/reports/schedules/{scheduledReport}', [ReportController::class, 'destroySchedule'])->name('reports.schedules.destroy');
        });

        // Inventory (Phase 9).
        Route::middleware('permission:inventory.view')->group(function () {
            Route::get('/inventory-items', [InventoryItemController::class, 'index'])->name('inventory-items.index');
            Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
            Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
            Route::get('/purchase-requests', [PurchaseRequestController::class, 'index'])->name('purchase-requests.index');
            Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
            Route::get('/goods-receipts', [GoodsReceiptController::class, 'index'])->name('goods-receipts.index');
        });
        Route::middleware('permission:inventory.manage')->group(function () {
            Route::get('/inventory-items/create', [InventoryItemController::class, 'create'])->name('inventory-items.create');
            Route::post('/inventory-items', [InventoryItemController::class, 'store'])->name('inventory-items.store');
            Route::get('/inventory-items/{item}/edit', [InventoryItemController::class, 'edit'])->name('inventory-items.edit');
            Route::put('/inventory-items/{item}', [InventoryItemController::class, 'update'])->name('inventory-items.update');
            Route::delete('/inventory-items/{item}', [InventoryItemController::class, 'destroy'])->name('inventory-items.destroy');
            Route::post('/inventory-items/adjust', [InventoryItemController::class, 'adjust'])->name('inventory-items.adjust');
            Route::post('/inventory-items/issue', [InventoryItemController::class, 'issue'])->name('inventory-items.issue');
            Route::post('/stock-issues/{issue}/return', [InventoryItemController::class, 'returnStock'])->name('stock-issues.return');
            Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
            Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
            Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
            Route::put('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
            Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');
            Route::post('/asset-categories', [AssetController::class, 'storeCategory'])->name('asset-categories.store');
            Route::delete('/asset-categories/{category}', [AssetController::class, 'destroyCategory'])->name('asset-categories.destroy');
            Route::post('/assets/{asset}/assignments', [AssetController::class, 'storeAssignment'])->name('assets.assignments.store');
            Route::post('/assets/{asset}/assignments/{assignment}/return', [AssetController::class, 'returnAssignment'])->name('assets.assignments.return');
            Route::post('/assets/{asset}/maintenance', [AssetController::class, 'storeMaintenance'])->name('assets.maintenance.store');
            Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
            Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
            Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
            Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
            Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
        });
        Route::middleware('permission:inventory.purchase')->group(function () {
            Route::post('/purchase-requests', [PurchaseRequestController::class, 'store'])->name('purchase-requests.store');
            Route::post('/purchase-requests/{pr}/decide', [PurchaseRequestController::class, 'decide'])->name('purchase-requests.decide');
            Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
            Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
            Route::get('/purchase-orders/{order}/edit', [PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
            Route::put('/purchase-orders/{order}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
            Route::delete('/purchase-orders/{order}', [PurchaseOrderController::class, 'destroy'])->name('purchase-orders.destroy');
            Route::post('/purchase-orders/{order}/send', [PurchaseOrderController::class, 'send'])->name('purchase-orders.send');
            Route::post('/purchase-orders/{order}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
        });

        // Website CMS: announcements & contact messages.
        Route::middleware('permission:announcements.view')->group(function () {
            Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        });
        Route::middleware('permission:announcements.manage')->group(function () {
            Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
            Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
            Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
            Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
            Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
        });

        Route::middleware('permission:messages.view')->group(function () {
            Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
        });
        Route::middleware('permission:messages.manage')->group(function () {
            Route::put('/messages/{message}', [MessageController::class, 'update'])->name('messages.update');
        });

        // Website CMS.
        Route::middleware('permission:website.pages.view')->group(function () {
            Route::get('/cms-pages', [\App\Http\Controllers\Admin\CmsPageController::class, 'index'])->name('cms-pages.index');
        });
        Route::middleware('permission:website.pages.create')->group(function () {
            Route::get('/cms-pages/create', [\App\Http\Controllers\Admin\CmsPageController::class, 'create'])->name('cms-pages.create');
            Route::post('/cms-pages', [\App\Http\Controllers\Admin\CmsPageController::class, 'store'])->name('cms-pages.store');
        });
        Route::middleware('permission:website.pages.update')->group(function () {
            Route::get('/cms-pages/{page}/edit', [\App\Http\Controllers\Admin\CmsPageController::class, 'edit'])->name('cms-pages.edit');
            Route::put('/cms-pages/{page}', [\App\Http\Controllers\Admin\CmsPageController::class, 'update'])->name('cms-pages.update');
            Route::post('/cms-pages/{page}/submit-review', [\App\Http\Controllers\Admin\CmsPageController::class, 'submitForReview'])->name('cms-pages.submit-review');
            Route::post('/cms-pages/{page}/revisions/{revision}/restore', [\App\Http\Controllers\Admin\CmsPageController::class, 'restoreRevision'])->name('cms-pages.revisions.restore');
        });
        Route::middleware('permission:website.approvals.manage')->group(function () {
            Route::post('/cms-pages/{page}/review', [\App\Http\Controllers\Admin\CmsPageController::class, 'review'])->name('cms-pages.review');
        });
        Route::middleware('permission:website.pages.publish')->group(function () {
            Route::delete('/cms-pages/{page}', [\App\Http\Controllers\Admin\CmsPageController::class, 'destroy'])->name('cms-pages.destroy');
        });

        Route::middleware('permission:website.manage')->group(function () {
            Route::get('/homepage-sections', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'index'])->name('homepage-sections.index');
            Route::get('/homepage-sections/create', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'create'])->name('homepage-sections.create');
            Route::post('/homepage-sections', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'store'])->name('homepage-sections.store');
            Route::get('/homepage-sections/{section}/edit', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'edit'])->name('homepage-sections.edit');
            Route::put('/homepage-sections/{section}', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'update'])->name('homepage-sections.update');
            Route::delete('/homepage-sections/{section}', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'destroy'])->name('homepage-sections.destroy');
        });

        Route::middleware('permission:website.menus.manage')->group(function () {
            Route::get('/menus', [\App\Http\Controllers\Admin\CmsMenuController::class, 'index'])->name('menus.index');
            Route::post('/menus', [\App\Http\Controllers\Admin\CmsMenuController::class, 'store'])->name('menus.store');
            Route::get('/menus/{menu}/edit', [\App\Http\Controllers\Admin\CmsMenuController::class, 'edit'])->name('menus.edit');
            Route::post('/menus/{menu}/items', [\App\Http\Controllers\Admin\CmsMenuController::class, 'storeItem'])->name('menus.items.store');
            Route::put('/menus/{menu}/items/{item}', [\App\Http\Controllers\Admin\CmsMenuController::class, 'updateItem'])->name('menus.items.update');
            Route::delete('/menus/{menu}/items/{item}', [\App\Http\Controllers\Admin\CmsMenuController::class, 'destroyItem'])->name('menus.items.destroy');
        });

        Route::middleware('permission:website.inquiries.view')->group(function () {
            Route::get('/inquiries', [\App\Http\Controllers\Admin\AdmissionInquiryController::class, 'index'])->name('inquiries.index');
            Route::get('/inquiries/{inquiry}', [\App\Http\Controllers\Admin\AdmissionInquiryController::class, 'show'])->name('inquiries.show');
        });
        Route::middleware('permission:website.inquiries.update')->group(function () {
            Route::put('/inquiries/{inquiry}', [\App\Http\Controllers\Admin\AdmissionInquiryController::class, 'update'])->name('inquiries.update');
            Route::put('/inquiries/{inquiry}/assign', [\App\Http\Controllers\Admin\AdmissionInquiryController::class, 'assign'])->name('inquiries.assign');
        });
        Route::middleware('permission:admissions.manage')->group(function () {
            Route::post('/inquiries/{inquiry}/convert', [\App\Http\Controllers\Admin\AdmissionInquiryController::class, 'convert'])->name('inquiries.convert');
        });

        Route::middleware('permission:website.visits.manage')->group(function () {
            Route::get('/visit-requests', [\App\Http\Controllers\Admin\CampusVisitRequestController::class, 'index'])->name('visit-requests.index');
            Route::put('/visit-requests/{visitRequest}', [\App\Http\Controllers\Admin\CampusVisitRequestController::class, 'update'])->name('visit-requests.update');
        });

        Route::middleware('permission:website.manage')->group(function () {
            Route::get('/faqs', [\App\Http\Controllers\Admin\CmsFaqController::class, 'index'])->name('faqs.index');
            Route::get('/faqs/create', [\App\Http\Controllers\Admin\CmsFaqController::class, 'create'])->name('faqs.create');
            Route::post('/faqs', [\App\Http\Controllers\Admin\CmsFaqController::class, 'store'])->name('faqs.store');
            Route::get('/faqs/{faq}/edit', [\App\Http\Controllers\Admin\CmsFaqController::class, 'edit'])->name('faqs.edit');
            Route::put('/faqs/{faq}', [\App\Http\Controllers\Admin\CmsFaqController::class, 'update'])->name('faqs.update');
            Route::delete('/faqs/{faq}', [\App\Http\Controllers\Admin\CmsFaqController::class, 'destroy'])->name('faqs.destroy');
        });

        Route::middleware('permission:website.manage')->group(function () {
            Route::get('/documents', [\App\Http\Controllers\Admin\CmsDocumentController::class, 'index'])->name('documents.index');
            Route::get('/documents/create', [\App\Http\Controllers\Admin\CmsDocumentController::class, 'create'])->name('documents.create');
            Route::post('/documents', [\App\Http\Controllers\Admin\CmsDocumentController::class, 'store'])->name('documents.store');
            Route::get('/documents/{document}/edit', [\App\Http\Controllers\Admin\CmsDocumentController::class, 'edit'])->name('documents.edit');
            Route::put('/documents/{document}', [\App\Http\Controllers\Admin\CmsDocumentController::class, 'update'])->name('documents.update');
            Route::delete('/documents/{document}', [\App\Http\Controllers\Admin\CmsDocumentController::class, 'destroy'])->name('documents.destroy');
        });

        Route::middleware('permission:website.manage')->group(function () {
            Route::get('/testimonials', [\App\Http\Controllers\Admin\CmsTestimonialController::class, 'index'])->name('testimonials.index');
            Route::get('/testimonials/create', [\App\Http\Controllers\Admin\CmsTestimonialController::class, 'create'])->name('testimonials.create');
            Route::post('/testimonials', [\App\Http\Controllers\Admin\CmsTestimonialController::class, 'store'])->name('testimonials.store');
            Route::get('/testimonials/{testimonial}/edit', [\App\Http\Controllers\Admin\CmsTestimonialController::class, 'edit'])->name('testimonials.edit');
            Route::put('/testimonials/{testimonial}', [\App\Http\Controllers\Admin\CmsTestimonialController::class, 'update'])->name('testimonials.update');
            Route::delete('/testimonials/{testimonial}', [\App\Http\Controllers\Admin\CmsTestimonialController::class, 'destroy'])->name('testimonials.destroy');
        });

        Route::middleware('permission:website.manage')->group(function () {
            Route::get('/leadership', [\App\Http\Controllers\Admin\CmsLeadershipController::class, 'index'])->name('leadership.index');
            Route::get('/leadership/create', [\App\Http\Controllers\Admin\CmsLeadershipController::class, 'create'])->name('leadership.create');
            Route::post('/leadership', [\App\Http\Controllers\Admin\CmsLeadershipController::class, 'store'])->name('leadership.store');
            Route::get('/leadership/{leadership}/edit', [\App\Http\Controllers\Admin\CmsLeadershipController::class, 'edit'])->name('leadership.edit');
            Route::put('/leadership/{leadership}', [\App\Http\Controllers\Admin\CmsLeadershipController::class, 'update'])->name('leadership.update');
            Route::delete('/leadership/{leadership}', [\App\Http\Controllers\Admin\CmsLeadershipController::class, 'destroy'])->name('leadership.destroy');
        });

        Route::middleware('permission:website.manage')->group(function () {
            Route::get('/banners', [\App\Http\Controllers\Admin\CmsBannerController::class, 'index'])->name('banners.index');
            Route::get('/banners/create', [\App\Http\Controllers\Admin\CmsBannerController::class, 'create'])->name('banners.create');
            Route::post('/banners', [\App\Http\Controllers\Admin\CmsBannerController::class, 'store'])->name('banners.store');
            Route::get('/banners/{banner}/edit', [\App\Http\Controllers\Admin\CmsBannerController::class, 'edit'])->name('banners.edit');
            Route::put('/banners/{banner}', [\App\Http\Controllers\Admin\CmsBannerController::class, 'update'])->name('banners.update');
            Route::delete('/banners/{banner}', [\App\Http\Controllers\Admin\CmsBannerController::class, 'destroy'])->name('banners.destroy');
        });

        Route::middleware('permission:website.manage')->group(function () {
            Route::get('/galleries', [\App\Http\Controllers\Admin\CmsGalleryController::class, 'index'])->name('galleries.index');
            Route::get('/galleries/create', [\App\Http\Controllers\Admin\CmsGalleryController::class, 'create'])->name('galleries.create');
            Route::post('/galleries', [\App\Http\Controllers\Admin\CmsGalleryController::class, 'store'])->name('galleries.store');
            Route::get('/galleries/{gallery}/edit', [\App\Http\Controllers\Admin\CmsGalleryController::class, 'edit'])->name('galleries.edit');
            Route::put('/galleries/{gallery}', [\App\Http\Controllers\Admin\CmsGalleryController::class, 'update'])->name('galleries.update');
            Route::delete('/galleries/{gallery}', [\App\Http\Controllers\Admin\CmsGalleryController::class, 'destroy'])->name('galleries.destroy');
            Route::post('/galleries/{gallery}/items', [\App\Http\Controllers\Admin\CmsGalleryController::class, 'storeItem'])->name('galleries.items.store');
            Route::delete('/galleries/{gallery}/items/{item}', [\App\Http\Controllers\Admin\CmsGalleryController::class, 'destroyItem'])->name('galleries.items.destroy');
        });

        Route::middleware('permission:website.events.manage')->group(function () {
            Route::get('/events', [\App\Http\Controllers\Admin\CmsEventController::class, 'index'])->name('events.index');
            Route::get('/events/create', [\App\Http\Controllers\Admin\CmsEventController::class, 'create'])->name('events.create');
            Route::post('/events', [\App\Http\Controllers\Admin\CmsEventController::class, 'store'])->name('events.store');
            Route::get('/events/{event}/edit', [\App\Http\Controllers\Admin\CmsEventController::class, 'edit'])->name('events.edit');
            Route::put('/events/{event}', [\App\Http\Controllers\Admin\CmsEventController::class, 'update'])->name('events.update');
            Route::delete('/events/{event}', [\App\Http\Controllers\Admin\CmsEventController::class, 'destroy'])->name('events.destroy');
        });

        Route::middleware('permission:website.media.manage')->group(function () {
            Route::get('/media', [\App\Http\Controllers\Admin\CmsMediaController::class, 'index'])->name('media.index');
            Route::post('/media', [\App\Http\Controllers\Admin\CmsMediaController::class, 'store'])->name('media.store');
            Route::put('/media/{media}', [\App\Http\Controllers\Admin\CmsMediaController::class, 'update'])->name('media.update');
            Route::delete('/media/{media}', [\App\Http\Controllers\Admin\CmsMediaController::class, 'destroy'])->name('media.destroy');
        });

        // System settings (institution profile + module preferences).
        Route::middleware('permission:institution.manage')->group(function () {
            Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
            Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        });
    });
});
