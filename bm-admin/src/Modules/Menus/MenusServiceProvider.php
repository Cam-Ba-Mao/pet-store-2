<?php
namespace BmAdmin\Modules\Menus;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class MenusServiceProvider extends ServiceProvider
{
    public function register()
    {
        // bind service, singleton nếu cần
    }

    public function boot()
    {
        $moduleName = strtolower(basename(__DIR__));
        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/Routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/Routes/api.php');

        // Load views
        $this->loadViewsFrom(__DIR__ . '/Views', $moduleName);

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        // Tùy chọn "Tự động thêm trang mới" của từng menu
        add_action('save_post', [\BmAdmin\Modules\Menus\Classes\NavMenu::class, 'autoAddPage'], 10, 3);
    }
}
