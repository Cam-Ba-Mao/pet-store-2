<?php
namespace BmContent\Plugins\BmRelease;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use BmAdmin\Core\Middleware\{
    AuthMiddleware,
    CheckUserSessionMiddleware,
    SetAdminLocaleMiddleware,
};
use BmContent\Plugins\BmRelease\Middleware\AdministratorOnly;

class PluginServiceProvider extends ServiceProvider
{
    public function register()
    {
        spl_autoload_register(function ($class) {
            if (str_starts_with($class, __NAMESPACE__ . '\\')) {
                $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen(__NAMESPACE__) + 1)) . '.php';
                if (is_file($file)) require_once $file;
            }
        });
    }

    public function boot()
    {
        Route::middleware(['web', AuthMiddleware::class, AdministratorOnly::class, CheckUserSessionMiddleware::class, SetAdminLocaleMiddleware::class])
            ->prefix('bm-admin/bm-release')
            ->group(__DIR__ . '/routes/web.php');

        // Không qua nhóm web: website khác gọi tới không có phiên đăng nhập hay mã CSRF
        Route::prefix('bm-cms')->group(__DIR__ . '/routes/server.php');

        $this->loadViewsFrom(__DIR__ . '/views', 'bm-release');

        app()->booted(function () {
            if (is_admin()) {
                Classes\Admin::init();
            }
        });
    }
}
