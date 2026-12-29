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

        // is_admin() và PAGENOW chỉ có giá trị sau khi ứng dụng khởi động xong
        app()->booted(function () use ($pluginName) {
            // Cron chạy từ dòng lệnh nên cũng cần hook này
            if (is_admin() || app()->runningInConsole()) {
                \BmAdmin\Modules\UpdateCore\Classes\Admin::init();
            }

            // Chỉ load UpdateCoreHook khi ở đúng trang hoặc đúng AJAX của Update Core
            if (is_admin() && PAGENOW === $pluginName) {
                \BmAdmin\Modules\UpdateCore\Classes\UpdateCoreHook::init();
            }
        });
    }
}
