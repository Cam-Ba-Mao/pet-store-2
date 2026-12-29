<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmAdmin\Client\Controllers\FrontendRouterController;
use BmAdmin\Client\Controllers\PostPasswordController;
use BmAdmin\Client\Middleware\FrontendOutputMiddleware;
use BmAdmin\Client\Middleware\MaintenanceModeMiddleware;

Route::middleware(['web', \BmAdmin\Core\Middleware\AuthMiddleware::class])->get('/clear-app-cache', function () {
    abort_unless(session('user_role') === 'administrator', 403);
    \Illuminate\Support\Facades\Cache::flush();
    return 'Cache cleared successfully!';
});

// 🟢 BỌC TOÀN BỘ LOGIC VÀO TRONG ROUTE GROUP HOẶC SỬ DỤNG AN TOÀN KHI KẾT NỐI DB SẴN SÀNG
Route::middleware(['web'])->group(function () {

    // Lấy dữ liệu ngôn ngữ và option bên trong group/closure để đảm bảo DB đã sẵn sàng hoàn toàn
    $pllData = function_exists('pll_get_languages_data') ? pll_get_languages_data() : null;
    $otherLanguagesRegex = $pllData ? $pllData['other_regex'] : 'en';
    $activeLangsRegex = $pllData ? $pllData['active_regex'] : 'vi|en';

    $hideDefaultLang = false;
    try {
        $hideDefaultLang = get_option('hide_default_lang') == 1;
    } catch (\Exception $e) {
        // Phòng ngừa lỗi kết nối chớp nhoáng khi request dồn dập
    }

    // Lấy middleware tại thời điểm ROUTE BẮT ĐẦU CHẠY
    $globalMiddlewares = apply_filters('bm_global_middlewares', [
        MaintenanceModeMiddleware::class, 
        FrontendOutputMiddleware::class
    ]);

    // Route Post Password
    Route::post('/{lang?}/post-password-verify', [PostPasswordController::class, 'verify'])
        ->middleware($globalMiddlewares);

    if ($hideDefaultLang) {
        // 1. Route cho các ngôn ngữ phụ (có prefix /en/, /ja/...)
        if (!empty($otherLanguagesRegex)) {
            Route::prefix('{lang}')
                ->middleware($globalMiddlewares)
                ->where(['lang' => $otherLanguagesRegex])
                ->group(function () {
                    Route::match(['get', 'post'], '/{slug?}', [FrontendRouterController::class, 'handle'])
                        ->where(['slug' => '.*']);
                });
        }

        // 2. Route Catch-All cho Ngôn ngữ Mặc định
        Route::middleware($globalMiddlewares)
            ->match(['get', 'post'], '/{slug?}', [FrontendRouterController::class, 'handle'])
            ->where('slug', '^(?!(' . $otherLanguagesRegex . '|bm-admin)(/|$)).*');

    } else {
        // Trường hợp Hiện ngôn ngữ mặc định (hide_default_lang = 0)
        Route::prefix('{lang}')
            ->middleware($globalMiddlewares)
            ->where(['lang' => $activeLangsRegex])
            ->group(function () {
                Route::match(['get', 'post'], '/{slug?}', [FrontendRouterController::class, 'handle'])
                    ->where(['slug' => '.*']);
            });

        Route::middleware($globalMiddlewares)
            ->match(['get', 'post'], '/{slug?}', [FrontendRouterController::class, 'handle'])
            ->where('slug', '^(?!(' . $activeLangsRegex . '|bm-admin)(/|$)).*');
    }
});