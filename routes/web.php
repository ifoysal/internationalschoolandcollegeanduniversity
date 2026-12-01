<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\DocumentVerifyController;
use App\Http\Controllers\Payment\PaymentCallbackController;
use App\Http\Controllers\Public\AnnouncementController as PublicAnnouncementController;
use App\Http\Controllers\Public\CampusController as PublicCampusController;
use App\Http\Controllers\Public\ContentController;
use App\Http\Controllers\Public\InquiryController;
use App\Http\Controllers\Public\MediaController;
use App\Http\Controllers\Public\PageController as PublicPageController;
use App\Http\Controllers\Public\ProgramController as PublicProgramController;
use App\Http\Controllers\Public\SiteController;
use App\Http\Controllers\Public\SitemapController;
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
    Route::get('/media/{media}', [MediaController::class, 'show'])->name('public.media.show');
    Route::get('/admissions/inquire', [InquiryController::class, 'inquire'])->name('public.admissions.inquire');
    Route::post('/admissions/inquire', [InquiryController::class, 'store'])
        ->middleware('throttle:10,1')->name('public.admissions.inquire.store');
    Route::get('/admissions/visit', [InquiryController::class, 'visit'])->name('public.admissions.visit');
    Route::get('/verify-document/{token}', [DocumentVerifyController::class, 'show'])->name('public.documents.verify');
    Route::get('/faqs', [ContentController::class, 'faqs'])->name('public.faqs');
    Route::get('/gallery', [ContentController::class, 'gallery'])->name('public.gallery.index');
    Route::get('/gallery/{gallery}', [ContentController::class, 'galleryShow'])->name('public.gallery.show');
    Route::get('/resources', [ContentController::class, 'resources'])->name('public.resources');
    Route::get('/events', [ContentController::class, 'events'])->name('public.events.index');
    Route::get('/events/{event}', [ContentController::class, 'eventShow'])->name('public.events.show');
    Route::get('/resources/{document}/download', [ContentController::class, 'download'])->name('public.resources.download');
    Route::post('/admissions/visit', [InquiryController::class, 'visitStore'])
        ->middleware('throttle:10,1')->name('public.admissions.visit.store');
    Route::post('/contact', [SiteController::class, 'contactStore'])
        ->middleware('throttle:10,1')
        ->name('public.contact.store');
    Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('public.sitemap');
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

    // Authenticator-app (TOTP) second-factor step during login.
    Route::get('/two-factor', [TwoFactorController::class, 'create'])
        ->name('two-factor.verify');
    Route::post('/two-factor', [TwoFactorController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('two-factor.verify.store');

    // Second-factor OTP step during login (pending session only).
    Route::get('/otp/verify', [OtpController::class, 'create'])
        ->name('otp.verify');
    Route::post('/otp/verify', [OtpController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('otp.verify.store');
    Route::post('/otp/resend', [OtpController::class, 'resend'])
        ->middleware('throttle:10,1')
        ->name('otp.resend');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// ---------- Payment gateway callbacks (public; verified server-side) ----------
Route::match(['get', 'post'], '/payments/callback/{gateway}', [PaymentCallbackController::class, 'handle'])
    ->middleware('throttle:60,1')
    ->name('payments.callback');

Route::middleware(['auth', 'password.changed', 'portal.context', 'session.active'])->group(function () {

    require __DIR__.'/account.php';
    require __DIR__.'/payments.php';
    require __DIR__.'/self.php';
    require __DIR__.'/student.php';
    require __DIR__.'/teacher.php';
    require __DIR__.'/staff.php';
    require __DIR__.'/parent.php';

    Route::prefix('admin')->name('admin.')->group(function () {
        require __DIR__.'/admin/organization.php';
        require __DIR__.'/admin/academic.php';
        require __DIR__.'/admin/people.php';
        require __DIR__.'/admin/attendance.php';
        require __DIR__.'/admin/finance.php';
        require __DIR__.'/admin/exams.php';
        require __DIR__.'/admin/operations.php';
        require __DIR__.'/admin/communication.php';
        require __DIR__.'/admin/inventory.php';
        require __DIR__.'/admin/website.php';
        require __DIR__.'/admin/system.php';
    });
});
