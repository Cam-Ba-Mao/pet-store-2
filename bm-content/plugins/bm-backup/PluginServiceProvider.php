<?php
namespace BmContent\Plugins\BmBackup;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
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
        // Bản sao lưu chứa cả database, và khôi phục thì thay cả website, nên chỉ quản trị viên được vào
        Route::middleware(['web', AuthMiddleware::class, Middleware\AdministratorOnly::class, SetAdminLocaleMiddleware::class])
            ->prefix('bm-admin')
            ->group(__DIR__ . '/routes/web.php');

        $this->loadTranslationsFrom(__DIR__ . '/lang', $pluginName);
        $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

        // Kiểm tra nếu chưa có bảng 'jobs' thì tự động gọi Artisan Migrate ngầm
        if (!bm_has_table('jobs')) {
            try {
                // 1. Xóa dòng ghi nhận migration cũ trong DB (nếu có) để ép Laravel chạy lại file này
                if (Schema::hasTable('migrations')) {
                    DB::table('migrations')
                        ->where('migration', 'like', '%create_jobs_table%')
                        ->delete();
                }

                // 2. Ép chạy lại duy nhất file migration tạo jobs
                Artisan::call('migrate', [
                    '--path' => 'database/migrations/0001_01_01_000002_create_jobs_table.php',
                    '--force' => true,
                ]);
                bm_forget_table_cache('jobs');
            } catch (\Exception $e) {
                \Log::error('Lỗi khởi tạo bảng jobs: ' . $e->getMessage());
            }
        }

        app()->booted(function () use ($pluginName) {
            $this->createTable();
            
            \BmContent\Plugins\BmBackup\Classes\Client::init();

            // 🟢 Đăng ký Cron Hook để nhận sự kiện từ routes/console.php
            \BmContent\Plugins\BmBackup\Classes\CronHook::init();

            if (is_admin()) {
                add_action('admin_head', function() {
                    bm_enqueue_style('backup', plugin_url('bm-backup/assets/css/bm-backup.min.css'), true);
                });
                
                add_action('admin_footer', function() {
                    bm_enqueue_script('backup', plugin_url('bm-backup/assets/js/bm-backup.js'), true);
                }); 

                \BmContent\Plugins\BmBackup\Classes\Admin::init();

                if(defined('PAGENOW') && PAGENOW === $pluginName) {
                    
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