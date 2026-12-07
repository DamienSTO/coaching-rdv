<?php

use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Client\ClientAreaController;
use App\Http\Controllers\Client\PaymentController;
use App\Http\Controllers\ClientAuthController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::get('slots', [BookingController::class, 'slots']);
    Route::post('bookings', [BookingController::class, 'store'])->middleware('throttle:5,1');

    Route::post('stripe/webhook', StripeWebhookController::class);

    Route::post('client/login', [ClientAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('client/me', [ClientAuthController::class, 'me']);

    Route::middleware('auth:client')->prefix('client')->group(function () {
        Route::post('logout', [ClientAuthController::class, 'logout']);
        Route::get('planning', [ClientAreaController::class, 'planning']);
        Route::get('contact', [ClientAreaController::class, 'contactInfo']);
        Route::post('contact', [ClientAreaController::class, 'sendMessage']);
        Route::get('payment', [PaymentController::class, 'config']);
        Route::post('payment/intent', [PaymentController::class, 'createIntent']);
        Route::post('payment/confirm', [PaymentController::class, 'confirm']);
    });

    Route::post('admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('admin/me', [AdminAuthController::class, 'me']);

    Route::middleware(['auth:web', EnsureAdmin::class])->prefix('admin')->group(function () {
        Route::post('logout', [AdminAuthController::class, 'logout']);
        Route::get('clients', [ClientController::class, 'index']);
        Route::get('clients/{client}', [ClientController::class, 'show']);
        Route::patch('clients/{client}', [ClientController::class, 'update']);
        Route::delete('clients/{client}', [ClientController::class, 'destroy']);
        Route::post('clients/{client}/code', [ClientController::class, 'generateCode']);
        Route::post('clients/{client}/sessions', [SessionController::class, 'store']);
        Route::get('sessions', [SessionController::class, 'index']);
        Route::patch('sessions/{session}', [SessionController::class, 'update']);
        Route::delete('sessions/{session}', [SessionController::class, 'destroy']);
        Route::get('messages', [MessageController::class, 'index']);
        Route::post('messages/{message}/read', [MessageController::class, 'markRead']);
    });
});

Route::get('/{any?}', function () {
    return view('app');
})->where('any', '^(?!api/).*$');
