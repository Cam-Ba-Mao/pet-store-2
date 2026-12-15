<?php
namespace BmContent\Plugins\BmSEO;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use BmContent\Plugins\BmSEO\Middlewares\RedirectMiddleware;
use BmContent\Plugins\BmSEO\Middlewares\NotFoundLogModel;
use BmAdmin\Core\Middleware\{
    AuthMiddleware,
    SetAdminLocaleMiddleware,
};

class PluginServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $pluginName = strtolower(basename(__DIR__));

        // Load route file
        Route::middleware(['web', AuthMiddleware::class, SetAdminLocaleMiddleware::class])
            ->prefix('bm-admin')
            ->group(__DIR__ . '/routes/web.php');

        
        $this->loadTranslationsFrom(__DIR__ . '/lang', $pluginName);
        // Load views (sử dụng namespace "bm-seo::")
        $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

        // Load migrations
        // $this->loadMigrationsFrom(__DIR__ . '/migrations');

        add_filter('bm_global_middlewares', function ($middlewares) {
            // Đẩy RedirectMiddleware vào đầu mảng trước
            array_unshift($middlewares, \BmContent\Plugins\BmSEO\Middlewares\RedirectMiddleware::class);
            
            // Tiếp theo đẩy Log404Middleware xuống sau RedirectMiddleware
            // Hoặc dùng array_merge / push tùy thuộc cấu hình core của bạn
            $middlewares[] = \BmContent\Plugins\BmSEO\Middlewares\Log404Middleware::class;

            return $middlewares;
        });

        app()->booted(function () use ($pluginName) {
            $this->createTable();
            
            // Khởi tạo Client được composer load tự động
            \BmContent\Plugins\BmSEO\Classes\Client::init();

            if (is_admin()) {
                add_action('admin_head', function() {
                    bm_enqueue_style('seo', plugin_url('bm-seo/assets/css/seo.css'), true);
                });
                
                add_action('admin_footer', function() {
                    bm_enqueue_script('seo', plugin_url('bm-seo/assets/js/seo.js'), true);
                }); 

                // 🔹 Init admin
                \BmContent\Plugins\BmSEO\Classes\Admin::init();
                \BmContent\Plugins\BmSEO\Classes\SEOHook::init();

                // 🔹 Only load hook when needed (performance)
                if(PAGENOW === $pluginName) {
                    \BmContent\Plugins\BmSEO\Classes\Hook::init();

                    if(SCREEN_ID == "bm-seo_redirects") {
                        
                    }

                    if(SCREEN_ID == "bm-seo_logs-404") {
                        
                    }
                }
            }  
        });
    }

    public function register()
    {
        $vendor = __DIR__ . '/vendor/autoload.php';
        if (file_exists($vendor)) {
            require_once $vendor;
        }
    }

    protected function createTable()
    {
        // Kiểm tra bảng đã tồn tại chưa
        if (!bm_has_table('bm_seo_settings')) {

            $sql = <<<SQL
                CREATE TABLE `bm_seo_settings` (
                    `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `separator` varchar(50) DEFAULT 'sc-pipe',
                    `before_title_tag` tinyint(1) DEFAULT 0,
                    `before_title_tag_text` varchar(255) DEFAULT NULL,
                    `after_title_tag` tinyint(1) DEFAULT 0,
                    `after_title_tag_text` varchar(255) DEFAULT NULL,
                    `before_metadesc_tag` tinyint(1) DEFAULT 0,
                    `before_metadesc_tag_text` varchar(255) DEFAULT NULL,
                    `after_metadesc_tag` tinyint(1) DEFAULT 0,
                    `after_metadesc_tag_text` varchar(255) DEFAULT NULL,
                    `urltypes` text DEFAULT NULL,
                    `blacklist` text DEFAULT NULL,
                    `created_at` timestamp NULL DEFAULT current_timestamp(),
                    `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);

            bm_forget_table_cache('bm_seo_settings');
        }

        if (!bm_has_table('bm_seo_indexable')) {

            $sql = <<<SQL
                CREATE TABLE `bm_seo_indexable` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `object_id` BIGINT NOT NULL,                -- ID của Page (3, 31, v.v...)
                    `object_type` VARCHAR(50) DEFAULT 'page',   -- Loại object (page, post, post_category ...)
                    `seo_title` varchar(255) DEFAULT NULL,
                    `meta_desc` text DEFAULT NULL,
                    `is_robots_noindex` TINYINT(1) NULL DEFAULT 0,
                    `created_at` TIMESTAMP NULL DEFAULT NULL,
                    `updated_at` TIMESTAMP NULL DEFAULT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);

            bm_forget_table_cache('bm_seo_indexable');
        }
        
        if (!bm_has_table('bm_redirects')) {

            $sql = <<<SQL
                CREATE TABLE `bm_redirects` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `old_url` varchar(1024) NOT NULL,
                    `new_url` varchar(1024) NOT NULL DEFAULT '/',
                    `method` enum('auto','refresh','location') NOT NULL DEFAULT 'auto',
                    `status_code` int(11) NOT NULL DEFAULT 301,
                    `is_active` tinyint(1) NOT NULL DEFAULT 0,
                    `hit_count` int(11) NOT NULL DEFAULT 0,
                    `created_at` datetime DEFAULT current_timestamp(),
                    `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    KEY `old_url` (`old_url`(768)),
                    KEY `is_active` (`is_active`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);

            bm_forget_table_cache('bm_redirects');
        }

        if (!bm_has_table('bm_seo_404_logs')) {

            $sql = <<<SQL
                CREATE TABLE `bm_seo_404_logs` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `url` varchar(1024) NOT NULL,
                    `ip_address` varchar(45) DEFAULT NULL,
                    `user_agent` text DEFAULT NULL,
                    `hit_count` int(11) NOT NULL DEFAULT 1,
                    `created_at` timestamp NULL DEFAULT current_timestamp(),
                    `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    KEY `url` (`url`(768))
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);

            // XÓA CACHE NGAY SAU KHI TẠO BẢNG THÀNH CÔNG
            bm_forget_table_cache('bm_seo_404_logs');
        }
    }
}
