<?php

namespace BmContent\Plugins\InternalLinks;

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
use BmContent\Plugins\InternalLinks\Models\InternalLink;
use BmContent\Plugins\InternalLinks\Models\InternalLinkSetting;

class PluginServiceProvider extends ServiceProvider
{
    protected string $pluginName = 'internal-links';

    public function boot()
    {
        // 🔹 Load resources
        Route::middleware(['web', AuthMiddleware::class, SetAdminLocaleMiddleware::class])
            ->prefix('bm-admin')
            ->group(__DIR__ . '/Routes/web.php');

        $this->loadViewsFrom(__DIR__ . '/Views', $this->pluginName);
        $this->loadTranslationsFrom(__DIR__ . '/Lang', $this->pluginName);

        // PAGENOW, SCREEN_ID chỉ có sau khi Core khởi động xong
        app()->booted(function () {
            $this->install();

            // 🔹 Gắn link vào nội dung ngoài website
            \BmContent\Plugins\InternalLinks\Classes\Client::init();

            if (is_admin()) {
                // 🔹 Init admin
                \BmContent\Plugins\InternalLinks\Classes\Admin::init();

                // 🔹 Only load hook when needed (performance)
                if (PAGENOW === $this->pluginName) {
                    \BmContent\Plugins\InternalLinks\Classes\Hook::init();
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

    protected function install()
    {
        app(InternalLink::class)->createTable();
        app(InternalLinkSetting::class)->createTable();
    }
}
