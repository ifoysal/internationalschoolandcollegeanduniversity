<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\InternalEventController;
use App\Http\Controllers\Admin\MessagingController;
use App\Http\Controllers\Admin\NoticeController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\WebhookEndpointController;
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
            Route::post('/payment-gateways/{gateway}/credentials', [\App\Http\Controllers\Admin\PaymentGatewayAdminController::class, 'saveCredentials'])->name('payment-gateways.credentials');
            Route::post('/payment-transactions/{transaction}/verify', [\App\Http\Controllers\Admin\PaymentGatewayAdminController::class, 'verify'])->name('payment-transactions.verify');
            Route::post('/payment-transactions/{transaction}/cancel', [\App\Http\Controllers\Admin\PaymentGatewayAdminController::class, 'cancel'])->name('payment-transactions.cancel');
            Route::post('/payment-transactions/{transaction}/refund', [\App\Http\Controllers\Admin\PaymentGatewayAdminController::class, 'refund'])->name('payment-transactions.refund');
            Route::get('/sms', [\App\Http\Controllers\Admin\SmsAdminController::class, 'index'])->name('sms.index');
            Route::post('/sms/test', [\App\Http\Controllers\Admin\SmsAdminController::class, 'sendTest'])->name('sms.test');
            Route::get('/sms/campaigns', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'index'])->name('sms.campaigns.index');
            Route::post('/sms/campaigns/preview', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'preview'])->name('sms.campaigns.preview');
            Route::post('/sms/campaigns', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'store'])->name('sms.campaigns.store');
            Route::get('/sms/campaigns/{campaign}', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'show'])->name('sms.campaigns.show');
            Route::post('/sms/campaigns/{campaign}/retry', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'retry'])->name('sms.campaigns.retry');
            Route::post('/sms/campaigns/{campaign}/cancel', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'cancel'])->name('sms.campaigns.cancel');
            Route::get('/sms/templates', [\App\Http\Controllers\Admin\SmsTemplateController::class, 'index'])->name('sms.templates.index');
            Route::post('/sms/templates', [\App\Http\Controllers\Admin\SmsTemplateController::class, 'store'])->name('sms.templates.store');
            Route::put('/sms/templates/{template}', [\App\Http\Controllers\Admin\SmsTemplateController::class, 'update'])->name('sms.templates.update');
            Route::delete('/sms/templates/{template}', [\App\Http\Controllers\Admin\SmsTemplateController::class, 'destroy'])->name('sms.templates.destroy');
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
