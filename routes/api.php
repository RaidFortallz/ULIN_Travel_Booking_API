<?php

use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminDestinationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DestinationController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('google', [AuthController::class, 'google'])->middleware('throttle:auth');
    Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:password');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password');
});

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    Route::post('email/verification-code', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:verification');
    Route::post('email/verify', [EmailVerificationController::class, 'verify'])
        ->middleware('throttle:verification');

    Route::put('profile', [ProfileController::class, 'update']);
    Route::post('profile/avatar', [ProfileController::class, 'avatar']);

    Route::get('destinations', [DestinationController::class, 'index']);
    Route::get('destinations/{slug}', [DestinationController::class, 'show'])
        ->where('slug', '[a-z0-9\-]+');

    Route::prefix('admin')->middleware(['admin', 'throttle:admin'])->group(function () {
    Route::get('summary', [AdminDashboardController::class, 'summary']);
    Route::post('destinations', [AdminDestinationController::class, 'store']);
});
});