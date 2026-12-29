<?php
namespace BmAdmin\Modules\Plugins;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class PluginsServiceProvider extends ServiceProvider
{
    public function register()
    {
        // bind service, singleton nếu cần
        require_once __DIR__.'/Helpers/helpers.php';
    }

    public function boot()
    {
        $pluginName = strtolower(basename(__DIR__));

        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/Routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/Routes/api.php');

        $this->loadTranslationsFrom(__DIR__ . '/lang', 'plugins');

        // Load views
        $this->loadViewsFrom(__DIR__ . '/Views', $pluginName);

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        // is_admin() và PAGENOW chỉ có giá trị sau khi ứng dụng khởi động xong
        app()->booted(function () use ($pluginName) {
            if (is_admin() && PAGENOW === $pluginName) {
                add_action('bm_ajax_upgrade_plugin', [\BmAdmin\Modules\Plugins\Classes\PluginsTableHook::class, 'ajaxUpgrade']);
            }
        });
    }
}
