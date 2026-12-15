<?php
    namespace BmContent\Plugins\BMForms;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

    use Illuminate\Support\ServiceProvider;
    use Illuminate\Support\Facades\Route;
    use BmAdmin\Core\Middleware\{
        AuthMiddleware,
        SetAdminLocaleMiddleware,
    };
    use BmContent\Plugins\BMForms\Console\Commands\CleanupTmpUploads;
    use Illuminate\Support\Str;
    use Illuminate\Support\Facades\Schema;
    use Illuminate\Support\Facades\DB;
    

    class PluginServiceProvider extends ServiceProvider
    {
        public function boot()
        {
            // \Log::info('PluginServiceProvider booted: ' . __NAMESPACE__);
            $this->createFormTables();

            $pluginName = strtolower(basename(__DIR__));

            // Admin route
            Route::middleware(['web', AuthMiddleware::class, SetAdminLocaleMiddleware::class])
                ->prefix('bm-admin')
                ->group(__DIR__ . '/routes/web.php');

            // Frontend route (public)
            Route::middleware(['web'])
                ->group(__DIR__ . '/routes/frontend.php');

            $this->loadTranslationsFrom(__DIR__ . '/lang', $pluginName);
            // Load views (sử dụng namespace "bm-forms::")
            $this->loadViewsFrom(__DIR__ . '/views', $pluginName);
            // Load migration
            $this->loadMigrationsFrom(__DIR__.'/migrations');
           
            app()->booted(function () use ($pluginName) {
                // Khởi tạo Client được composer load tự động
                \BmContent\Plugins\BMForms\Classes\Client::init();

                if (is_admin()) {
                    add_action('admin_head', function() {
                        bm_enqueue_style('bm-forms', plugin_url('bm-forms/assets/css/style.css'), true);
                    });

                    add_action('admin_footer', function() {
                        // bm_enqueue_script('bm-forms', plugin_url('bm-forms/assets/js/script.js'), true);
                    });

                    // 🔹 Init admin
                    \BmContent\Plugins\BMForms\Classes\Admin::init();
                    
                    // 🔹 Only load hook when needed (performance)
                    if(TAXONOMY === $pluginName && TYPENOW === 'index') {
                        
                    }

                    if(TAXONOMY === $pluginName && TYPENOW === 'entries') {
                        
                    }
                }  
            });

            if ($this->app->runningInConsole()) {
                $this->commands([
                    CleanupTmpUploads::class,
                ]);
            }
        }

        public function register()
        {
            // Load helper
            require_once __DIR__.'/Helper/helpers.php';
            
            $vendor = __DIR__ . '/vendor/autoload.php';
            if (file_exists($vendor)) {
                require_once $vendor;
            }
        }

        protected function createFormTables()
        {
            // 1. Tạo bảng bm_forms nếu chưa tồn tại
            if (!bm_has_table('bm_forms')) {
                DB::statement("
                    CREATE TABLE `bm_forms` (
                      `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                      `title` varchar(255) NOT NULL,
                      `shortcode` varchar(255) DEFAULT NULL,
                      `fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`fields`)),
                      `recaptcha` tinyint(1) NOT NULL DEFAULT 0,
                      `upload_hash` varchar(64) DEFAULT NULL,
                      `notification_emails` text DEFAULT NULL,
                      `google_sheet_enable` tinyint(1) NOT NULL DEFAULT 0,
                      `google_sheet_id` varchar(255) DEFAULT NULL,
                      `google_sheet_tab_name` varchar(255) DEFAULT NULL,
                      `created_at` timestamp NULL DEFAULT current_timestamp(),
                      `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                      PRIMARY KEY (`id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                ");
                bm_forget_table_cache('bm_forms');
            }

            // 2. Tạo bảng bm_form_entries nếu chưa tồn tại
            if (!bm_has_table('bm_form_entries')) {
                DB::statement("
                    CREATE TABLE `bm_form_entries` (
                      `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                      `form_id` int(10) UNSIGNED NOT NULL,
                      `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`data`)),
                      `ip_address` varchar(45) DEFAULT NULL,
                      `user_agent` text DEFAULT NULL,
                      `created_at` timestamp NULL DEFAULT current_timestamp(),
                      `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                      PRIMARY KEY (`id`),
                      KEY `form_id` (`form_id`),
                      CONSTRAINT `bm_form_entries_ibfk_1` FOREIGN KEY (`form_id`) 
                        REFERENCES `bm_forms` (`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                ");
                bm_forget_table_cache('bm_form_entries');
            }
        }
    }