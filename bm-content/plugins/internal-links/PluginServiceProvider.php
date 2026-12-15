<?php

namespace BmContent\Plugins\InternalLinks;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Providers\PluginsProvider;
use BmContent\Plugins\InternalLinks\Models\InternalLink;
use BmContent\Plugins\InternalLinks\Models\InternalLinkSetting;

class PluginServiceProvider extends PluginsProvider
{
    protected string $pluginName = 'internal-links';

    public function boot()
    {
        parent::boot();

        $this->install();

        // 🔹 Load resources
        $this->loadViewsFrom(__DIR__ . '/Views', $this->pluginName);
        $this->loadTranslationsFrom(__DIR__ . '/Lang', $this->pluginName);

        // 🔹 Init admin
        \BmContent\Plugins\InternalLinks\Classes\Admin::init();

        // 🔹 Only load hook when needed (performance)
        if (is_admin() && (PAGENOW === $this->pluginName)) {
            \BmContent\Plugins\InternalLinks\Classes\Hook::init();
        }
    }

    public function register()
    {
        parent::register();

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