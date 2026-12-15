<?php
namespace BmAdmin\Modules\Comment;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class CommentServiceProvider extends ServiceProvider
{
    public function register()
    {
        // bind service, singleton nếu cần
    }

    public function boot()
    {
        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/Routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/Routes/api.php');

        // Load views
        $moduleName = strtolower(basename(__DIR__)); // Lấy tên thư mục module
        // Load translations chung cho toàn bộ module Comment với namespace 'comment'
        $this->loadTranslationsFrom(__DIR__ . '/lang', 'comment');
        $this->loadViewsFrom(__DIR__ . '/Views', $moduleName);

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        app()->booted(function () {
            if (!is_admin()) return;
        });
    }
}
