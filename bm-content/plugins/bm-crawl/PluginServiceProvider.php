<?php
namespace BmContent\Plugins\BMCrawl;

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
            \BmContent\Plugins\BMCrawl\Classes\Client::init();

            if (is_admin()) {
                // 🔹 Init admin
                \BmContent\Plugins\BMCrawl\Classes\Admin::init();

                // 🔹 Only load hook when needed (performance)
                if(PAGENOW === $pluginName) {
                    \BmContent\Plugins\BMCrawl\Classes\Hook::init();

                    add_action('admin_head', function() {
                        bm_enqueue_style('crawl', plugin_url('bm-crawl/assets/css/style.css'), true);
                    });

                    add_action('admin_footer', function() {
                        bm_enqueue_script('crawl', plugin_url('bm-crawl/assets/js/crawl-plugin.js'), true);
                    });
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
