<?php
namespace BmContent\Plugins\Hello;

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

        
        $this->loadTranslationsFrom(__DIR__ . '/lang', $pluginName);
        // Load views (sử dụng namespace "hello::")
        $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

        // Load migrations
        // $this->loadMigrationsFrom(__DIR__ . '/migrations');

        app()->booted(function () use ($pluginName) {
            // Khởi tạo Client được composer load tự động
            \BmContent\Plugins\Hello\Classes\Client::init();

            if (is_admin()) {
                // 🔹 Init admin
                \BmContent\Plugins\Hello\Classes\Admin::init();

                // 🔹 Only load hook when needed (performance)
                if(PAGENOW === $pluginName) {
                    \BmContent\Plugins\Hello\Classes\Hook::init();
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
    }
}
