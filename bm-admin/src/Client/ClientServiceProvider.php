<?php
namespace BmAdmin\Client;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;

class ClientServiceProvider extends ServiceProvider
{
    public function boot()
    {
        // \Log::debug('AppServiceProvider booted!');
        // Load translations client
        $this->loadTranslationsFrom(base_path('bm-admin/src/Client/Lang'), 'client');

        // 1. Nạp Core Helpers & Hook mặc định sớm ngay trong boot()
        // để các plugin/module chạy trong pha booted đã có sẵn bm_enqueue_style, add_action...
        $this->loadCoreHelpers();
        $this->loadHookDefault();

        // 2. Các phần phụ thuộc route/view/theme vẫn giữ trong booted
        $this->app->booted(function () {
            $this->loadRoutesFrom(__DIR__.'/Routes/web.php');
            $this->loadViewsFrom(__DIR__.'/Views', 'client');

            if (!request()->is('bm-admin') && !request()->is('bm-admin/*') && !request()->is('bm-login') && !request()->is('bm-login/*')) {
                $functionsPath = get_template_directory(). "functions.php";
                if (file_exists($functionsPath)) {
                    require_once $functionsPath;
                    do_action('after_setup_theme');
                }

                $this->loadThemeTranslations();

                do_action('init');
            }
        });
    }

    protected function loadThemeTranslations()
    {
        $themePath = get_template_directory();
        $langPath  = $themePath . 'lang';

        if (is_dir($langPath)) {
            // namespace 'theme' để phân biệt
            $this->loadTranslationsFrom($langPath, 'theme');
        }
    }

    protected function loadHookDefault()
    {
        $hookDefault = base_path('bm-admin/src/Client/Hook/hook_default.php');

        if (file_exists($hookDefault)) {
            require_once $hookDefault;
        }
    }

    protected function loadCoreHelpers()
    {
        $systemHelper = base_path('bm-admin/src/Client/Helpers/system_helper.php');

        // 1. Load system_helper.php trước
        if (file_exists($systemHelper)) {
            require_once $systemHelper;
        }

        // 2. Lấy tất cả file .php trong thư mục Helpers
        $helpers = glob(base_path('bm-admin/src/Client/Helpers/*.php'));

        // 3. Sắp xếp & require (Bỏ qua system_helper đã load ở bước 1)
        sort($helpers, SORT_STRING);
        foreach ($helpers as $helper) {
            if ($helper !== $systemHelper) {
                require_once $helper;
            }
        }
    }
    
}
