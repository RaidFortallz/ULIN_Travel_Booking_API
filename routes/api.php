
<?php

use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminDestinationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\BookingOptionsController;
use App\Http\Controllers\Api\BookingQuoteController;
use App\Http\Controllers\Api\DestinationController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;


//auth
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('google', [AuthController::class, 'google'])->middleware('throttle:auth');
    Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:password');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password');
});

//midtrans
Route::post('payments/midtrans/notification', [MidtransWebhookController::class, 'notification'])
    ->middleware('throttle:300,1');

Route::get('payments/finish', [MidtransWebhookController::class, 'finish']);

// auth

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    Route::post('email/verification-code', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:verification');

    Route::post('email/verify', [EmailVerificationController::class, 'verify'])
        ->middleware('throttle:verification');

    Route::put('profile', [ProfileController::class, 'update']);
    Route::post('profile/avatar', [ProfileController::class, 'avatar']);

    Route::post('devices', [DeviceTokenController::class, 'store'])
          ->middleware('throttle:30,1');
    Route::delete('devices', [DeviceTokenController::class, 'destroy']);

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/summary', [NotificationController::class, 'summary']);
    Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('notifications/{id}/read', [NotificationController::class, 'read'])
         ->whereNumber('id');

    Route::get('destinations', [DestinationController::class, 'index']);
    Route::get('destinations/{slug}', [DestinationController::class, 'show'])
          ->where('slug', '[a-z0-9\-]+');

    Route::middleware('verified.email')->group(function () {
        Route::get('destinations/{slug}/booking-options', [BookingOptionsController::class, 'show'])
            ->where('slug', '[a-z0-9\-]+');

        Route::post('bookings/quote', [BookingQuoteController::class, 'store'])
            ->middleware('throttle:60,1');

        Route::get('bookings', [BookingController::class, 'index']);

        Route::post('bookings', [BookingController::class, 'store'])
            ->middleware('throttle:20,1');

        Route::get('bookings/{code}', [BookingController::class, 'show'])
            ->where('code', '[A-Za-z0-9\-]+');

        Route::post('bookings/{code}/pay', [BookingController::class, 'pay'])
            ->middleware('throttle:20,1')
            ->where('code', '[A-Za-z0-9\-]+');

        Route::post('bookings/{code}/cancel', [BookingController::class, 'cancel'])
            ->where('code', '[A-Za-z0-9\-]+');
    });

    Route::prefix('admin')->middleware(['admin', 'throttle:admin'])->group(function () {
    Route::get('summary', [AdminDashboardController::class, 'summary']);

    Route::get('destinations', [AdminDestinationController::class, 'index']);
    Route::post('destinations', [AdminDestinationController::class, 'store']);

    Route::get('destinations/{slug}', [AdminDestinationController::class, 'show'])
        ->where('slug', '[a-z0-9\-]+');
    Route::post('destinations/{slug}', [AdminDestinationController::class, 'update'])
        ->where('slug', '[a-z0-9\-]+');
    Route::post('destinations/{slug}/archive', [AdminDestinationController::class, 'archive'])
        ->where('slug', '[a-z0-9\-]+');
    Route::post('destinations/{slug}/restore', [AdminDestinationController::class, 'restore'])
        ->where('slug', '[a-z0-9\-]+');
    Route::delete('destinations/{slug}', [AdminDestinationController::class, 'destroy'])
        ->where('slug', '[a-z0-9\-]+');
});
});
