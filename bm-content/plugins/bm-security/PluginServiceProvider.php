<?php
namespace BmContent\Plugins\BmSecurity;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use BmAdmin\Core\Middleware\{
    AuthMiddleware,
    CheckPermissionMiddleware,
    CheckUserSessionMiddleware,
    SetAdminLocaleMiddleware,
};

class PluginServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $pluginName = strtolower(basename(__DIR__));

        // Load route file
        Route::middleware(['web', AuthMiddleware::class, SetAdminLocaleMiddleware::class, CheckPermissionMiddleware::class, CheckUserSessionMiddleware::class])
            ->prefix('bm-admin')
            ->group(__DIR__ . '/routes/web.php');

        $this->loadTranslationsFrom(__DIR__ . '/lang', $pluginName);
        $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

        add_filter('bm_global_middlewares', function ($middlewares) {
            // Đẩy BlockIpMiddleware lên đầu danh sách để kiểm tra IP trước tiên
            array_unshift($middlewares, \BmContent\Plugins\BmSecurity\Middlewares\BlockIpMiddleware::class);
            return $middlewares;
        });

        // Đăng ký Middleware chặn IP vào trang Login
        add_filter('bm_login_route_middleware', function ($middlewares) {
            array_unshift($middlewares, \BmContent\Plugins\BmSecurity\Middlewares\BlockIpMiddleware::class);
            return $middlewares;
        });

        // Đăng ký Middleware chặn IP vào cả trang Admin (nếu cần)
        add_filter('bm_admin_route_middleware', function ($middlewares) {
            array_unshift($middlewares, \BmContent\Plugins\BmSecurity\Middlewares\BlockIpMiddleware::class);
            return $middlewares;
        });

        app()->booted(function () use ($pluginName) {
            $this->createTable();
            
            \BmContent\Plugins\BmSecurity\Classes\Client::init();

            if (is_admin()) {
                add_action('admin_head', function() {
                    bm_enqueue_style('security', plugin_url('bm-security/assets/css/bm-security.css'), true);
                });
                
                add_action('admin_footer', function() {
                    bm_enqueue_script('security', plugin_url('bm-security/assets/js/bm-security.js'), true);
                }); 

                \BmContent\Plugins\BmSecurity\Classes\Admin::init();

                if(defined('PAGENOW') && PAGENOW === $pluginName) {
                    \BmContent\Plugins\BmSecurity\Classes\SecurityHook::init();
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

        // Load helper
        require_once __DIR__.'/Helper/helpers.php';    
    }

    protected function createTable()
    {
        // 1. Bảng lưu nhật ký bảo mật
        if (!bm_has_table('bm_security_logs')) {
            $sql = <<<SQL
                CREATE TABLE `bm_security_logs` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `event_type` varchar(50) NOT NULL,
                    `url` varchar(1024) NULL,
                    `ip_address` varchar(45) NOT NULL,
                    `user_agent` text DEFAULT NULL,
                    `details` text DEFAULT NULL,
                    `created_at` timestamp NULL DEFAULT current_timestamp(),
                    `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    KEY `ip_address` (`ip_address`),
                    KEY `event_type` (`event_type`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_security_logs');
        }

        // 2. Bảng lưu danh sách IP bị khóa
        if (!bm_has_table('bm_blocked_ips')) {
            $sql = <<<SQL
                CREATE TABLE `bm_blocked_ips` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `ip_address` varchar(45) NOT NULL,
                    `reason` varchar(255) DEFAULT 'Tự động khóa do vi phạm bảo mật',
                    `blocked_until` timestamp NOT NULL,
                    `created_at` timestamp NULL DEFAULT current_timestamp(),
                    `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `ip_address` (`ip_address`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_blocked_ips');
        }
    }
}