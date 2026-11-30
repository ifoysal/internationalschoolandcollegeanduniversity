<?php

use Illuminate\Support\Facades\Route;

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
