<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\MessageController;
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
