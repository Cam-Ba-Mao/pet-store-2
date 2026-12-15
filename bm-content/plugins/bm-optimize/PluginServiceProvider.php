<?php
namespace BmContent\Plugins\BmOptimize;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use BmAdmin\Core\Middleware\{
        AuthMiddleware,
        SetAdminLocaleMiddleware,
    };

class PluginServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $pluginName = strtolower(basename(__DIR__));

        // Load route file
        Route::middleware(['web', AuthMiddleware::class, SetAdminLocaleMiddleware::class])
                ->prefix('bm-admin')
                ->group(__DIR__ . '/routes/web.php');
        
        Route::middleware(['web'])
                ->group(__DIR__ . '/routes/frontend.php');

        // Load views (sử dụng namespace "optimize::")
        $this->loadViewsFrom(__DIR__ . '/views', 'optimize');

        // Load migrations
        // $this->loadMigrationsFrom(__DIR__ . '/migrations');

        app()->booted(function () use ($pluginName) {
            // Khởi tạo Client được composer load tự động
            \BmContent\Plugins\BmOptimize\Classes\Client::init();

            if (is_admin()) {
                // 🔹 Init admin
                \BmContent\Plugins\BmOptimize\Classes\Admin::init();

                // 🔹 Only load hook when needed (performance)
                if(PAGENOW === $pluginName) {
                    \BmContent\Plugins\BmOptimize\Classes\Hook::init();
                }
            }
        });
    }

    public function register()
    {
        $vendor = __DIR__ . '/vendor/autoload.php';
        if (file_exists($vendor)) {
            require_once $vendor;
        }

        // Load helper
        require_once __DIR__.'/Helper/helper-cache.php';    
    }
}
