<?php
    namespace BmContent\Plugins\BmCustomFields;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

    use Illuminate\Support\ServiceProvider;
    use Illuminate\Support\Facades\DB;
    
    class PluginServiceProvider extends ServiceProvider
    {
        public function boot()
        {
            $pluginName = strtolower(basename(__DIR__));

            // Load route file
            $this->loadRoutesFrom(__DIR__.'/routes/web.php');
            $this->loadTranslationsFrom(__DIR__ . '/lang', $pluginName);
            // Load views (sử dụng namespace "bm-custom-fields::")
            $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

            app()->booted(function () use ($pluginName) {
                $this->createTable();
                if (is_admin()) {
                    // Media: báo ảnh đang được dùng trong các trường ACF. Chạy sau để thấy cả loại nội dung của plugin khác
                    add_filter('media_usage_sources', function ($sources) {
                        foreach (['post', 'page', 'post_category', 'post_tag', 'product', 'product_category'] as $type) {
                            if (isset($sources[$type])) {
                                $sources[$type]['children'][] = ['bm_cf_data', 'object_id', ['field_data' => 'Trường ACF'], ['object_type' => $type]];
                            }
                        }

                        return $sources + ['option_page' => [
                            'label' => 'Trang tùy chọn', 'table' => 'bm_cf_data', 'columns' => [],
                            'title' => fn ($row) => DB::table('bm_cf_groups')->where('field_type', $row->object_type)->value('title') ?: basename($row->object_type),
                            'url' => fn ($row) => 'bm-custom-fields/options/' . basename($row->object_type),
                            'children' => [['bm_cf_data', 'id', ['field_data' => 'Trường ACF'], [['object_type', 'like', 'option_page/%']]]],
                        ]];
                    }, 20);

                    add_action('admin_head', function() {
                        bm_enqueue_style('bm-custom-fields', plugin_url('bm-custom-fields/assets/css/style.css'), true);
                    });

                    add_action('admin_footer', function() use ($pluginName) {
                        bm_enqueue_script('bm-custom-fields', plugin_url('bm-custom-fields/assets/js/script.js'), true);
                        bm_enqueue_script('bm-custom-fields-media', plugin_url('bm-custom-fields/assets/js/media.js'), true);
                        bm_enqueue_script('bm-custom-fields-required', plugin_url('bm-custom-fields/assets/js/required.js'), true);
                        bm_enqueue_script('bm-custom-fields-conditions', plugin_url('bm-custom-fields/assets/js/conditions.js'), true);
                        if (\BmContent\Plugins\BmCustomFields\Classes\Fields::$hasLink) {
                            echo view('bm-custom-fields::admin.link_modal')->render();
                            bm_enqueue_script('bm-custom-fields-link', plugin_url('bm-custom-fields/assets/js/link.js'), true);
                        }
                        if (PAGENOW === $pluginName) {
                            bm_enqueue_script('bm-custom-fields-builder', plugin_url('bm-custom-fields/assets/js/builder.js'), true);
                        }
                    });

                    // 🔹 Init admin
                    \BmContent\Plugins\BmCustomFields\Classes\Admin::init();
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
            if (!bm_has_table('bm_cf_groups')) {
                $sql = <<<SQL
                    CREATE TABLE `bm_cf_groups` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `title` VARCHAR(255) NOT NULL,              -- Tên nhóm (Ví dụ: "Cấu hình trang Giới thiệu")
                        `field_type` VARCHAR(50) DEFAULT NULL,      -- Áp dụng cho Template nào (Ví dụ: "page-templates/about")
                        `fields` LONGTEXT DEFAULT NULL,             -- Danh sách các cấu hình Field (Ví dụ: "text, textarea, repeater")
                        `status` TINYINT(1) NOT NULL DEFAULT 1, -- 🌟 Thêm trường status: 1 = Active, 0 = Deactivat
                        `author_id` INT NOT NULL,
                        `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    SQL;

                DB::statement($sql);
            }

            if (!bm_has_table('bm_cf_data')) {
                $sql = <<<SQL
                    CREATE TABLE `bm_cf_data` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `object_id` BIGINT NOT NULL,                -- ID của Page (3, 31, v.v...)
                        `object_type` VARCHAR(50) DEFAULT 'page',   -- Loại object (page, post...)
                        `field_data` LONGTEXT DEFAULT NULL,         -- Mảng dữ liệu đã serialize/json (Tiếng Anh hoặc Tiếng Việt)
                        `created_at` TIMESTAMP NULL DEFAULT NULL,
                        `updated_at` TIMESTAMP NULL DEFAULT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    SQL;

                DB::statement($sql);
            }
        }
    }