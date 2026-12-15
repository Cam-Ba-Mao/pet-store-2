<?php
namespace BmContent\Plugins\BmSEO\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\URL;
use BmContent\Plugins\BmSEO\Models\NotFoundLogModel;

class NotFoundLogTableHook {

    public static function init() { 
        add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'], 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
    }
    
    public static function __views_edit_filter($views) {
        $totalCount = NotFoundLogModel::count();
        if ($totalCount) {
            $linkFilter = admin_url(TAXONOMY, 'index');
            $views['all'] = sprintf(
                '<a href="%s" class="current">%s <span class="count">(%s)</span></a>',
                $linkFilter,
                __('Tất cả'),
                $totalCount
            );
        }
        return apply_filters('views_edit-'.TYPENOW, $views);
    }

    public static function manage_columns($columns) {
        return [
            'checkbox'   => '<input type="checkbox" name="checkall">',
            'url'        => 'URL bị lỗi (404)',
            'hit_count'  => 'Số lần xuất hiện',
            'ip_address' => 'IP gần nhất',
            'user_agent' => 'Trình duyệt / Bot',
            'date'       => 'Thời gian cập nhật',
            'action'     => 'Tác vụ',
        ];
    }

    public static function manage_sortable_columns($columns) {
        $columns['url']       = 'url';
        $columns['hit_count'] = 'hit_count';
        $columns['date']      = 'updated_at';
        return $columns;
    }

    public static function bulk_actions($actions) {
        return [
            'delete'    => 'Xóa',
            'clear_all' => 'Xóa tất cả Log',
        ];
    }

    public static function manage_custom_column($column, $log_id, $log)
    {
        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $log->id . '">';
                break;

            case 'url':
                // Giải mã chuỗi URL-encode về ký tự gốc
                $decodedUrl = urldecode($log->url);
                
                echo '<strong style="color: #d9534f;">/' . e($decodedUrl) . '</strong>';
                break;

            case 'hit_count':
                echo '<span class="bm-badge bg-red" style="font-size: 13px">' . $log->hit_count . '</span>';
                break;

            case 'ip_address':
                echo '<code>' . e($log->ip_address ?? 'N/A') . '</code>';
                break;

            case 'user_agent':
                if (empty($log->user_agent)) {
                    echo '<small class="text-muted">Không xác định</small>';
                    break;
                }

                // 1. Nếu là BOT
                if (function_exists('is_bot') && is_bot($log->user_agent)) {
                    $agent = get_agent($log->user_agent);
                    $botName = $agent->robot() ?: 'Bot / Script';
                    
                    // Thêm white-space: nowrap; và display: inline-flex để khóa icon + text trên 1 dòng
                    echo '<span class="bm-badge" tooltip="' . e($log->user_agent) . '" style="white-space: nowrap; display: inline-flex; align-items: center; gap: 5px;">';
                    echo '<i class="fa-solid fa-robot"></i> ' . e($botName);
                    echo '</span>';
                    break;
                }

                // 2. Nếu là Người dùng thật
                $browser = function_exists('get_browser_full') ? get_browser_full($log->user_agent) : 'N/A';
                $osDevice = function_exists('get_os_device_full') ? get_os_device_full($log->user_agent) : '';

                echo '<div tooltip="' . e($log->user_agent) . '" style="white-space: nowrap;">';
                echo '<strong><i class="fa-solid fa-globe"></i> ' . e($browser) . '</strong><br>';
                echo '<small style="color: #666;"><i class="fa-solid fa-laptop"></i> ' . e($osDevice) . '</small>';
                echo '</div>';
                break;

            case 'date':
                echo $log->updated_at ? $log->updated_at->format('d/m/Y H:i') : '';
                break;

            case 'action':
                echo '<div class="row_action">';
                
                // Nút "Chuyển thành Redirect 302"
                echo '<button class="btn-action" tooltip="Tạo Redirect 302" type="button" 
                            onclick="event.preventDefault(); document.getElementById(\'convert-form-' . $log->id . '\').submit();"
                            style="background: #28a745; color: #fff; border: none; padding: 4px 8px; border-radius: 4px;">';
                echo '<i class="fa-solid fa-share" style="font-size: 12px;"></i>';
                echo '</button>';

                // Nút "Xóa bỏ"
                echo '<button class="btn-action action-delete" tooltip="Xóa bỏ" type="submit" 
                            onclick="event.preventDefault(); 
                                if (do_delete(' . $log->id . ')) {
                                    document.getElementById(\'delete-form-' . $log->id . '\').submit();
                                }">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                echo '</button>';

                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        return 'url';
    }

    public static function post_index_row_actions($actions, $log_id, $log)
    {            
        $viewUrl = URL::to($log->url);

        $actions['convert'] = '<li><a class="row-action row-action-edit" href="#" onclick="event.preventDefault(); document.getElementById(\'convert-form-' . $log->id . '\').submit();">Tạo Redirect 302</a></li>';

        $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault();
            if (do_delete(' . $log->id . ')) {
                document.getElementById(\'delete-form-' . $log->id . '\').submit();
            }">Xóa</a></li>';

        $actions['view'] = '<li><a class="row-action row-action-view" href="' . $viewUrl . '" target="_blank">Xem Link Lỗi</a></li>';
        
        return $actions;
    }
}