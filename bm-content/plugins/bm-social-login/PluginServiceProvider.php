<?php
namespace BmContent\Plugins\BmSocialLogin;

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
        // CHỈ load middleware 'web' cơ bản ở đây để tránh chặn route public
        Route::middleware(['web'])
            ->group(__DIR__ . '/routes/web.php');
        
        $this->loadTranslationsFrom(__DIR__ . '/lang', $pluginName);
        // Load views (sử dụng namespace "bm-social-login::")
        $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

        // Load migrations
        // $this->loadMigrationsFrom(__DIR__ . '/migrations');

        app()->booted(function () use ($pluginName) {
            // Khởi tạo Client được composer load tự động
            \BmContent\Plugins\BmSocialLogin\Classes\Client::init();

            add_action('login_head', function() {
                bm_enqueue_style('social-login', plugin_url('bm-social-login/assets/css/style.css'), true);
            });
            
            add_action('login_footer', function() {
                bm_enqueue_script('social-login', plugin_url('bm-social-login/assets/js/script.js'), true);
            }); 

            if (is_admin()) {
                // 🔹 Init admin
                \BmContent\Plugins\BmSocialLogin\Classes\Admin::init();

                // 🔹 Only load hook when needed (performance)
                if(PAGENOW === $pluginName) {
                    \BmContent\Plugins\BmSocialLogin\Classes\Hook::init();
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
