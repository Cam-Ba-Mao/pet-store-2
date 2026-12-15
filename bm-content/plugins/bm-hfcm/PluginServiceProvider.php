<?php
namespace BmContent\Plugins\BMHFCM;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

        app()->booted(function () use ($pluginName) {
            $this->createTranslationsTable();
            // Khởi tạo Client được composer load tự động
            \BmContent\Plugins\BMHFCM\Classes\Client::init();

            if (is_admin()) {
                // 🔹 Init admin
                \BmContent\Plugins\BMHFCM\Classes\Admin::init();

                // 🔹 Only load hook when needed (performance)
                if(PAGENOW === $pluginName) {
                    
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

    protected function createTranslationsTable()
    {
        if (!bm_has_table('bm_hfcm_scripts')) {
            $sql = <<<SQL
                CREATE TABLE `bm_hfcm_scripts` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `name` varchar(100) DEFAULT NULL,
                    `snippet` longtext DEFAULT NULL,
                    `location` varchar(100) NOT NULL,
                    `status` enum('active','inactive') NOT NULL DEFAULT 'active',
                    `created_by` varchar(300) DEFAULT NULL,
                    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);
        }
    }
}