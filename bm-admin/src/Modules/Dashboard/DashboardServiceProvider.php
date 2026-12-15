<?php
namespace BmAdmin\Modules\Dashboard;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;

class DashboardServiceProvider extends ServiceProvider
{
    public function register()
    {
        // bind service, singleton nếu cần
        require_once __DIR__.'/Helpers/user_agent.php';
    }

    public function boot()
    {
        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/Routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/Routes/api.php');

        // Load views
        $moduleName = strtolower(basename(__DIR__)); // Lấy tên thư mục module
        // Load translations chung cho toàn bộ module Dashboard với namespace 'dashboard'
        $this->loadTranslationsFrom(__DIR__ . '/lang', 'dashboard');
        $this->loadViewsFrom(__DIR__ . '/Views', $moduleName);

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        app()->booted(function () use ($moduleName) {
            if (is_admin()) {
                \BmAdmin\Modules\Dashboard\Classes\Admin::init();
            }  
        });
    }
}
