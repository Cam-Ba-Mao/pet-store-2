<?php
namespace BmAdmin\Modules\Plugins\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;

class PluginsTableHook {
    
    public static function init() {  
        // add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        // add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_post']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
        add_filter('manage_'.SCREEN_ID.'_row_classes', [self::class, 'manage_row_classes'] , 10, 2);
        add_action('bm_ajax_upgrade_plugin', [self::class, 'ajaxUpgrade']);
        // add_action('bm_ajax_upgrade_plugin', [app(\BmAdmin\Modules\Plugins\Controllers\PluginsController::class), 'ajaxUpgrade']);
    }

    public static function ajaxUpgrade(Request $request)
    {
        $slug = $request->input('slug');
        $packageUrl = urldecode($request->input('package_url'));

        if (!$slug || !$packageUrl) {
            return response()->json(['success' => false, 'message' => 'Thông tin không hợp lệ.'], 400);
        }

        try {
            $tempZipPath = storage_path("app/temp_{$slug}.zip");
            $response = Http::timeout(60)->get($packageUrl);

            if ($response->failed()) {
                return response()->json(['success' => false, 'message' => 'Không thể tải gói cập nhật.'], 400);
            }

            File::put($tempZipPath, $response->body());

            $zip = new \ZipArchive();
            if ($zip->open($tempZipPath) === TRUE) {
                $zip->extractTo(plugin_path());
                $zip->close();

                File::delete($tempZipPath);

                // Dọn dẹp rác macOS
                $macOSDir = plugin_path('__MACOSX');
                if (File::exists($macOSDir)) File::deleteDirectory($macOSDir);

                $targetPluginPath = plugin_path($slug);
                if (File::exists($targetPluginPath)) {
                    foreach (File::glob($targetPluginPath . '/._*') as $file) {
                        File::delete($file);
                    }
                }

                // Lấy thông tin phiên bản mới nhất để cập nhật lại UI
                $info = get_plugin_info($slug);

                return response()->json([
                    'success' => true,
                    'message' => "Plugin {$slug} đã được cập nhật thành công!",
                    'new_version' => $info['version'] ?? ''
                ]);
            }

            return response()->json(['success' => false, 'message' => 'Không thể giải nén file cập nhật.'], 500);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }

    public static function manage_row_classes($classes, $plugin) {
        if ($plugin->status) {
            $classes[] = 'active';
        }
        return $classes;
    }

    function __views_edit_filter($views) {
        $key = 'status';
        $status = [
            'pending' => __('plugins::plugins.Chờ xử lý'),
            'processing' => __('plugins::plugins.Đang xử lý'),
            'completed' => __('plugins::plugins.Hoàn thành'),
            'cancelled' => __('plugins::plugins.Đã hủy'),
        ];
        $currentStatus = request($key, 'all');
        $postCount = OrderModel::count();
        if($postCount) {
            $linkFilter = admin_url(TAXONOMY, 'index');
            $classCurrent = ($currentStatus === 'all') ? 'current' : '';
            $views['all'] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, __('admin::global.Tất cả'), $postCount);
            foreach ($status as $status => $label) {
                $count = OrderModel::where($key, $status)->count();
                if($count) {
                    $linkFilter = admin_url(TAXONOMY, 'index', [$key => $status]);
                    $classCurrent = ($currentStatus === $status) ? 'current' : '';
                    $views[$status] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, $label, $count);
                }
            }
        }
        
        return apply_filters('views_edit-'.TYPENOW, $views);
    }

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 1),
            [
                'name' => 'Plugin',                    
                'description' => __('plugins::plugins.Mô tả'),
            ],
            // array_slice($columns, 4)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['status'] = 'status';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'active' => __('plugins::plugins.Kích hoạt'),
            'deactivate' => __('plugins::plugins.Ngừng kích hoạt'),
            'delete' => __('admin::global.Xóa'),
        ]);
        return $actions;
    }

    public static function restrict_manage_post($which) {
        
        if($which === 'top') {
            $categories = admin_context('categories'); 
            echo '<div class="actions bulkfilters">';
                echo '<select class="bm-form-control" name="cat_id" id="cat_id">';
                echo '<option value="" selected="selected">Tất cả chuyên mục</option>';
                if (!empty($categories)) {
                    foreach ($categories as $category) {
                        $selected = request('cat_id') == $category->id ? 'selected' : '';
                        echo "<option value='{$category->id}' {$selected}>{$category->title}</option>";
                    }
                }
                echo '</select>';

                echo '<select class="bm-form-control" name="filter_date" id="filter_date">';
                echo '<option value="">Tất cả các ngày</option>';
                echo '<option value="today" '.(request('filter_date') == 'today' ? 'selected' : '').'>Hôm nay</option>';
                echo '<option value="yesterday" '.(request('filter_date') == 'yesterday' ? 'selected' : '').'>Hôm qua</option>';
                echo '<option value="this_week" '.(request('filter_date') == 'this_week' ? 'selected' : '').'>Tuần này</option>';
                echo '<option value="this_month" '.(request('filter_date') == 'this_month' ? 'selected' : '').'>Tháng này</option>';
                echo '<option value="7_days_ago" '.(request('filter_date') == '7_days_ago' ? 'selected' : '').'>7 ngày trước</option>';
                echo '<option value="30_days_ago" '.(request('filter_date') == '30_days_ago' ? 'selected' : '').'>30 ngày gần đây</option>';
                echo '<option value="90_days_last" '.(request('filter_date') == '90_days_last' ? 'selected' : '').'>90 ngày gần đây</option>';
                echo '</select>';

                echo '<input class="bm-btn" type="submit" name="filter" value="Lọc">';
            echo '</div>';
        }
    }

    public static function manage_custom_column($column, $plugin_id, $plugin)
    {
        switch ($column) {
            case 'checkbox':
                echo '<span>';
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $plugin_id. '">';
                echo '</span>';
                break;

            case 'name':
                echo $plugin->title;
                break;

            case 'description':
                $description = htmlspecialchars(strip_tags($plugin->description) ?? '');
                $version     = htmlspecialchars($plugin->version ?? '1.0');
                $author      = htmlspecialchars($plugin->author ?? 'Unknown');
                $authorUri   = htmlspecialchars($plugin->author_uri ?? 'Unknown');
                $detailsLink = htmlspecialchars($plugin->details_link ?? '#');
                $name        = htmlspecialchars($plugin->title ?? '');

                // Render dòng thông báo Update
                $updateHtml = '';
                if (!empty($plugin->has_update)) {
                    $updateHtml = <<<HTML
                    <div class="plugin-update-notice" id="notice-{$plugin->name}" style="background: #fff8e5; border-left: 4px solid #ffb900; padding: 8px 12px; margin-top: 8px; display: flex; align-items: center; gap: 8px;">
                        <svg class="update-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#d63638" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                            <path d="M21.5 2v6h-6M2.5 22v-6h6"></path>
                            <path d="M2 11.5a10 10 0 0 1 18.8-4.3L21.5 8M2.5 16l1.2 1.2A10 10 0 0 0 22 12.5"></path>
                        </svg>
                        <div>
                            Đã có phiên bản mới <strong>{$plugin->new_version}</strong> cho <strong>{$name}</strong>. 
                            <a href="javascript:void(0);" 
                            class="btn-btn-upgrade-plugin" 
                            data-slug="{$plugin->name}" 
                            data-package="{$plugin->package_url}"
                            style="color: #d63638; font-weight: bold; margin-left: 4px;">Cập nhật ngay</a>
                        </div>
                    </div>
                    HTML;
                }

                echo <<<HTML
                <div class="plugin-info">
                    <div class="plugin-description">
                        <p>{$description}</p>
                    </div>
                    <div class="plugin-meta">
                        Phiên bản {$version} | Bởi <a href="{$authorUri}">{$author}</a> | 
                        <a href="{$detailsLink}" class="btn-action open-plugin-details-modal" aria-label="Xem chi tiết về {$name}">
                            Xem chi tiết
                        </a>
                    </div>
                    {$updateHtml}
                </div>
                HTML;
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'name';
        return $column;
    }

    public static function post_index_row_actions($actions, $plugin_id, $plugin)
    {
        $toggleUrl = admin_url('plugins', 'action', ['do' => 'toggle', 'slug' => $plugin->name]);
        $deleteUrl = admin_url('plugins', 'action', ['do' => 'delete', 'slug' => $plugin->name]);

        $actions['toggle'] = '<li><a class="row-action row-action-edit" href="' . $toggleUrl . '">'. ($plugin->status ? 'Ngừng kích hoạt' : 'Kích hoạt') .'</a></li>';

        if(!$plugin->status) {
            $actions['delete'] = '<li><a class="row-action row-action-delete"  href="' . $deleteUrl . '" 
                    onclick="event.preventDefault(); 
                        if (confirm(\'Bạn sắp Xóa plugin ' . htmlspecialchars($plugin->name) . ' này vĩnh viễn?\\nHành động này không thể hoàn tác\')) {
                            window.location = this.href;
                        }">Xóa</a></li>';
        }
        
        return $actions;
    }
}