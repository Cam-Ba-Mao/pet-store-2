<?php
namespace BmAdmin\Modules\Post;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class PostServiceProvider extends ServiceProvider
{
    public function register()
    {
        // bind service, singleton nếu cần
        require_once __DIR__.'/Helpers/helpers.php';
    }

    public function boot()
    {
        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/Routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/Routes/api.php');

        // Load views
        $moduleName = strtolower(basename(__DIR__)); // Lấy tên thư mục module
        $this->loadViewsFrom(__DIR__ . '/Views', $moduleName);

        // Load translations chung cho toàn bộ module Post với namespace 'post'
        $this->loadTranslationsFrom(__DIR__ . '/lang', 'post');

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        // Dynamic helper loader
        app()->booted(function () {
            if (is_admin()) {
                \BmAdmin\Modules\Post\Classes\PostHook::init();
            }

        });
    }
}
