<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmCustomFields\Controllers\BmCFController;
use BmContent\Plugins\BmCustomFields\Controllers\OptionPageController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Response;
use BmAdmin\Core\Middleware\{
    AuthMiddleware,
    CheckPermissionMiddleware,
    CheckUserSessionMiddleware,
    SetAdminLocaleMiddleware,
};

Route::prefix('bm-admin')
    ->middleware(['web', AuthMiddleware::class, SetAdminLocaleMiddleware::class, CheckPermissionMiddleware::class, CheckUserSessionMiddleware::class])
    ->group(function () {
        Route::match(['GET', 'POST'], 'bm-custom-fields', [BmCFController::class, 'index']);
        Route::get('bm-custom-fields/create', [BmCFController::class, 'create']);
        Route::post('bm-custom-fields/store', [BmCFController::class, 'store']);
        Route::get('bm-custom-fields/edit/{id}', [BmCFController::class, 'edit']);
        Route::post('bm-custom-fields/update/{id}', [BmCFController::class, 'update']);
        Route::delete('bm-custom-fields/delete/{id}', [BmCFController::class, 'delete']);

        // Route hiển thị Form nhập liệu cấu hình của Option Page
        Route::get('bm-custom-fields/options/{slug}', [OptionPageController::class, 'show']);
        // Route xử lý khi bấm Save/Update form
        Route::post('bm-custom-fields/options/{slug}', [OptionPageController::class, 'save']);
    });

