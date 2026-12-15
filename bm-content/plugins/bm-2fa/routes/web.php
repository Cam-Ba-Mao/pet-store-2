<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
use Illuminate\Support\Facades\Route;
use BmContent\Plugins\Bm2FA\Controllers\BM2FAController;
use BmContent\Plugins\Bm2FA\Controllers\OtpController;

Route::get('/options/bm-2fa', [BM2FAController::class, 'index']);
Route::post('/options/bm-2fa/update', [BM2FAController::class, 'update']);

Route::get('/otp', [OtpController::class, 'index']);
Route::post('/otp/check', [OtpController::class, 'checkOtp']);
Route::post('/otp/resend', [OtpController::class, 'resend']);
