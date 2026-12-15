<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BmSocialLogin\Controllers\SocialLoginController;
use BmContent\Plugins\BmSocialLogin\Controllers\AdminLoginController;
use BmContent\Plugins\BmSocialLogin\Controllers\ZaloController;
use BmAdmin\Core\Middleware\AuthMiddleware;
use BmAdmin\Core\Middleware\SetAdminLocaleMiddleware;

/*
|--------------------------------------------------------------------------
| 1. PUBLIC ROUTES (Dành cho khách / Người chưa đăng nhập)
|--------------------------------------------------------------------------
*/
// Lưu ý: Các route này chạy dưới dạng public (không cần check AuthMiddleware admin)
Route::group([], function () {
    // Route xử lý login Google
    Route::post('bm-login/auth/google-login', [AdminLoginController::class, 'onLoginGoogle']);
    
    // Các route xử lý login Zalo
    Route::get('bm-login/zalo', [AdminLoginController::class, 'redirectToZalo']);
    Route::get('bm-login/zalo/callback', [AdminLoginController::class, 'handleZaloCallback']);

    // Liên kết Zalo ID với user (khi đang login)
    Route::get('/zalo-connect', [ZaloController::class, 'redirectToZaloConnectLink']);
    Route::get('/zalo-connect/callback', [ZaloController::class, 'handleZaloConnectCallback']);
});

/*
|--------------------------------------------------------------------------
| 2. ADMIN / PROTECTED ROUTES (Bắt buộc phải Đăng nhập)
|--------------------------------------------------------------------------
| Nhóm này tái cấu trúc lại đúng các middleware cũ của hệ thống để bảo mật
*/
Route::group([
    'middleware' => [AuthMiddleware::class, SetAdminLocaleMiddleware::class],
    'prefix' => 'bm-admin'
], function () {
    
    Route::match(['GET', 'POST'], 'options/bm-social-login', [SocialLoginController::class, 'index']);
    
});