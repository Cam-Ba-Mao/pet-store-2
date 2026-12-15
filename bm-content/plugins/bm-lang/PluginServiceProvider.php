<?php
namespace BmContent\Plugins\BmLang;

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
        $this->createTranslationsTable();
        $pluginName = strtolower(basename(__DIR__));
        
        Route::middleware(['web', AuthMiddleware::class, SetAdminLocaleMiddleware::class])
            ->prefix('bm-admin')
            ->group(__DIR__ . '/routes/web.php');
            
        $this->loadTranslationsFrom(__DIR__ . '/lang', $pluginName);
        $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

        app()->booted(function () use ($pluginName) {
            \BmContent\Plugins\BmLang\Classes\Client::init();

            if (is_admin()) {
                add_action('admin_head', function() {
                    bm_enqueue_style('pll', plugin_url('bm-lang/assets/css/style.css'), true);
                });
                
                add_action('admin_footer', function() {
                    bm_enqueue_script('pll', plugin_url('bm-lang/assets/js/script.js'), true);
                }); 

                // 🔹 Init admin
                \BmContent\Plugins\BmLang\Classes\Admin::init();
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

    protected function createTranslationsTable()
    {
        // Kiểm tra bảng đã tồn tại chưa
        if (!Schema::hasTable('bm_languages')) {

            $sql = <<<SQL
                CREATE TABLE `bm_languages` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `code` VARCHAR(10) NOT NULL UNIQUE,          -- vd: 'vi', 'en', 'ja', 'zh'
                    `locale` VARCHAR(15) NOT NULL,          -- vd: 'vi-VN', 'en-US'
                    `name` VARCHAR(100) NOT NULL,                 -- vd: 'Tiếng Việt', 'English', 'Japanese'
                    `icon` VARCHAR(255) NULL,                     -- Lưu đường dẫn ảnh (flags/vi.svg) hoặc class CSS (fi fi-vn)
                    `is_default` TINYINT(1) NOT NULL DEFAULT 0,   -- Xác định ngôn ngữ gốc/mặc định
                    `status` TINYINT(1) NOT NULL DEFAULT 1,       -- 1: Bật, 0: Tắt
                    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);

            // Thêm dữ liệu mẫu bằng Query Builder
            DB::table('bm_languages')->insert([
                [
                    'code'       => 'vi',
                    'locale'     => 'vi-VN',
                    'name'       => 'Tiếng Việt',
                    'icon'       => 'vn.png',
                    'is_default' => 1, // Mặc định
                    'status'     => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'code'       => 'en',
                    'locale'     => 'en-US',
                    'name'       => 'English',
                    'icon'       => 'us.png',
                    'is_default' => 0,
                    'status'     => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            ]);
        }
        
        if (!Schema::hasTable('bm_translations')) {

            $sql = <<<SQL
                CREATE TABLE `bm_translations` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `object_id` INT UNSIGNED NOT NULL,
                    `object_type` VARCHAR(150) NOT NULL,
                    `lang` VARCHAR(10) NOT NULL DEFAULT 'vi',
                    `translation_group` INT UNSIGNED NOT NULL,
                    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
                    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

                    UNIQUE KEY `unique_translation` (`object_type`, `object_id`, `lang`),
                    INDEX `translation_group_idx` (`translation_group`),
                    INDEX `lang_idx` (`lang`),
                    INDEX `type_idx` (`object_type`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);
        }
    }
}