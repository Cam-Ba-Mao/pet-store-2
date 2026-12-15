<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use BmAdmin\Core\Middleware\{
    AuthMiddleware,
    CheckPermissionMiddleware,
    CheckUserSessionMiddleware,
    SetAdminLocaleMiddleware,
    SetAjaxLocaleMiddleware,
};
use BmAdmin\Modules\Login\Controllers\LoginController;
use BmAdmin\Modules\LostPassword\Controllers\LostPasswordController;
use BmAdmin\Core\Controllers\DynamicAdminRouter;
use BmAdmin\Core\Controllers\SseController;

/*******************************************************
 * Routes bm-ajax and refresh-csrf
********************************************************/
Route::middleware(['web', SetAjaxLocaleMiddleware::class])->group(function () {
    Route::get('/refresh-csrf', function () {
        return response()->json(['token' => csrf_token()]);
    });

    Route::match(['get', 'post'], '/bm-ajax', [
        \BmAdmin\Core\Controllers\AjaxController::class,
        'index'
    ]);
});

/*******************************************************
 * Routes cho admin & login
********************************************************/
// 1. Áp dụng Middleware cho Module Login (cho phép Plugin hook vào qua bm_login_route_middleware)
$loginMiddlewares = apply_filters('bm_login_route_middleware', ['web']);

Route::middleware($loginMiddlewares)->group(function () {
    // Module Login 
    Route::prefix('bm-login')->group(function () {
        Route::get('/', [LoginController::class, 'showLoginForm']);
        Route::post('/', [LoginController::class, 'login']);

        // Quên mật khẩu
        Route::get('/lostpassword', [LostPasswordController::class, 'showForm']);
        Route::post('/lostpassword', [LostPasswordController::class, 'sendResetEmail']);

        // Đặt lại mật khẩu
        Route::get('/reset-password', [LostPasswordController::class, 'showResetForm']);
        Route::post('/reset-password', [LostPasswordController::class, 'resetPassword']);
    });

    // Module Logout 
    Route::get('/bm-logout', [LoginController::class, 'logout']);
});

// 2. Router động cho admin
Route::middleware('web')->group(function () {
    $adminMiddlewares = [
        AuthMiddleware::class,
        CheckPermissionMiddleware::class,
        CheckUserSessionMiddleware::class,
        SetAdminLocaleMiddleware::class
    ];

    // Cho phép các Plugin chèn thêm Middleware của họ vào trang Admin
    $adminMiddlewares = apply_filters('bm_admin_route_middleware', $adminMiddlewares);

    // Áp dụng vào Route động
    Route::any('bm-admin/{any?}', [DynamicAdminRouter::class, 'handle'])
        ->where('any', '.*')
        ->middleware($adminMiddlewares);
});