<?php
namespace BmContent\Plugins\BmToc;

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
        // Load views (sử dụng namespace "bm-toc::")
        $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

        // Load migrations
        // $this->loadMigrationsFrom(__DIR__ . '/migrations');

        app()->booted(function () use ($pluginName) {
            // Khởi tạo Client được composer load tự động
            \BmContent\Plugins\BmToc\Classes\Client::init();

            if (!is_admin()) {
                add_action('bm_head', function() {
                    bm_enqueue_style('toc', plugin_url('bm-toc/assets/css/toc.min.css'), true, ['preload' => true]);
                });

                add_action('bm_footer', function() {
                    bm_enqueue_script('toc', plugin_url('bm-toc/assets/js/toc.min.js'), true);
                });
            }

            if (is_admin()) {
                add_action('admin_head', function() {
                    bm_enqueue_style('toc', plugin_url('bm-toc/assets/css/admin/options-toc.css'), true);
                });

                add_action('admin_footer', function() {
                    bm_enqueue_script('toc', plugin_url('bm-toc/assets/js/admin/options-toc.js'), true);
                });

                // 🔹 Init admin
                \BmContent\Plugins\BmToc\Classes\Admin::init();

                // 🔹 Only load hook when needed (performance)
                if(PAGENOW === $pluginName) {
                    \BmContent\Plugins\BmToc\Classes\Hook::init();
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
        require_once __DIR__.'/Helper/helpers.php';    
    }
}
