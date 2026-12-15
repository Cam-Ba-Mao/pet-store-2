<?php
namespace BmContent\Plugins\BmSecurity\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmSecurity\Models\SecurityLogModel;

class SecurityHook {

    public static function init() { 
        add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'], 10, 3);
    }
    
    public static function __views_edit_filter($views) {
        $totalCount = SecurityLogModel::count();
        $linkFilter = admin_url(TAXONOMY, 'index');
        $views['all'] = sprintf(
            '<a href="%s" class="current">%s <span class="count">(%s)</span></a>',
            $linkFilter,
            __('Tất cả Log'),
            $totalCount
        );
        return apply_filters('views_edit-'.TYPENOW, $views);
    }

    public static function manage_columns($columns) {
        return [
            'checkbox'   => '<input type="checkbox" name="checkall">',
            'event_type' => 'Hành vi',
            'ip_address' => 'Địa chỉ IP',
            'details'    => 'Chi tiết / Lý do',
            'url'        => 'URL truy cập',
            'user_agent' => 'Thiết bị / Agent',
            'date'       => 'Thời gian',
            'action'     => 'Thao tác',
        ];
    }

    public static function bulk_actions($actions) {
        return [
            'delete'    => 'Xóa log đã chọn',
            'clear_all' => 'Dọn dẹp tất cả Log',
        ];
    }

    public static function manage_custom_column($column, $log_id, $log)
    {
        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $log->id . '">';
                break;

            case 'event_type':
                $badgeClass = 'bg-orange';
                if ($log->event_type === 'login_failed') {
                    $badgeClass = 'bg-red';
                } elseif ($log->event_type === 'login_success') {
                    $badgeClass = 'bg-green';
                } elseif ($log->event_type === 'sensitive_file_scan') {
                    $badgeClass = 'bg-purple';
                }
                echo '<span class="bm-badge ' . $badgeClass . '">' . e($log->event_type) . '</span>';
                break;

            case 'ip_address':
                echo '<code>' . e($log->ip_address) . '</code>';
                break;

            case 'details':
                echo '<span style="font-size: 13px; color: #333;">' . e($log->details ?: 'N/A') . '</span>';
                break;

            case 'url':
                echo '<small style="color: #666; word-break: break-all;">' . e($log->url ?: 'N/A') . '</small>';
                break;

            case 'user_agent':
                if (empty($log->user_agent)) {
                    echo '<small class="text-muted">Không xác định</small>';
                    break;
                }

                // 1. Nếu là BOT / Script
                if (function_exists('is_bot') && is_bot($log->user_agent)) {
                    $agent = get_agent($log->user_agent);
                    $botName = $agent ? ($agent->robot() ?: 'Bot / Script') : 'Bot / Script';
                    
                    echo '<span class="bm-badge bg-red" tooltip="' . e($log->user_agent) . '" style="white-space: nowrap; display: inline-flex; align-items: center; gap: 5px;">';
                    echo '<i class="fa-solid fa-robot"></i> ' . e($botName);
                    echo '</span>';
                    break;
                }

                // 2. Nếu là Người dùng thật
                $browser = function_exists('get_browser_full') ? get_browser_full($log->user_agent) : 'Browser';
                $osDevice = function_exists('get_os_device_full') ? get_os_device_full($log->user_agent) : 'Device';

                echo '<div tooltip="' . e($log->user_agent) . '" style="white-space: nowrap;">';
                echo '<strong><i class="fa-solid fa-globe"></i> ' . e($browser) . '</strong><br>';
                echo '<small style="color: #666;"><i class="fa-solid fa-laptop"></i> ' . e($osDevice) . '</small>';
                echo '</div>';
                break;

            case 'date':
                echo $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '';
                break;

            case 'action':
                echo '<div class="row_action">';
                echo '<button class="btn-action action-delete" tooltip="Xóa log" type="submit" 
                            onclick="event.preventDefault(); 
                                if (confirm(\'Bạn có chắc muốn xóa dòng này?\')) {
                                    document.getElementById(\'delete-form-' . $log->id . '\').submit();
                                }">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa">';
                echo '</button>';
                echo '</div>';
                break;
        }
    }
}