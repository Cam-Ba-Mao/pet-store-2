<?php
namespace BmAdmin\Modules\UpdateCore;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class UpdateCoreServiceProvider extends ServiceProvider
{
    public function register()
    {
        // bind service, singleton nếu cần
        require_once __DIR__.'/Helpers/helpers.php';
    }

    public function boot()
    {
        $pluginName = 'update-core';

        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/Routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/Routes/api.php');

        // Load views
        $this->loadViewsFrom(__DIR__ . '/Views', $pluginName);

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        if (is_admin()) {
            // Luôn chạy Admin::init ở mọi trang để Cron Job nhận diện action
            \BmAdmin\Modules\UpdateCore\Classes\Admin::init();
            
            // Chỉ load UpdateCoreHook khi ở đúng trang hoặc đúng AJAX của Update Core
            if (PAGENOW === $pluginName) {
                \BmAdmin\Modules\UpdateCore\Classes\UpdateCoreHook::init();
            }
        }
    }
}
