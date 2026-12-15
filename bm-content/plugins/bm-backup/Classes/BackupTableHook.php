<?php
namespace BmContent\Plugins\BmBackup\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmBackup\Services\BackupService;

class BackupTableHook
{   
    public static function init() { 
        add_filter('views_edit-' . SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_' . SCREEN_ID . '_posts_columns', [self::class, 'manage_columns']);
        add_filter('bulk_actions_' . SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('manage_' . SCREEN_ID . '_posts_custom_column', [self::class, 'manage_custom_column'], 10, 3);
    }
    
    public static function __views_edit_filter($views) {
        $backups = BackupService::getBackupList();
        $totalCount = count($backups);
        $linkFilter = admin_url(TAXONOMY, 'index');
        
        $views['all'] = sprintf(
            '<a href="%s" class="current">%s <span class="count">(%s)</span></a>',
            $linkFilter,
            __('Tất cả bản sao lưu'),
            $totalCount
        );
        
        return apply_filters('views_edit-' . TYPENOW, $views);
    }

    public static function manage_columns($columns) {
        return [
            'checkbox'   => '<input type="checkbox" name="checkall">',
            'name'       => 'Tên file sao lưu',
            'status'     => 'Trạng thái',
            'size'       => 'Dung lượng',
            'created_at' => 'Thời gian tạo',
            'action'     => 'Thao tác',
        ];
    }

    public static function bulk_actions($actions) {
        return [
            'delete' => 'Xóa bản sao lưu đã chọn',
        ];
    }

    public static function manage_custom_column($column, $log_id, $row)
    {
        // Chuyển đổi $row nếu truyền vào dưới dạng mảng hoặc object
        $row = (object) $row;
        $filename = $row->name ?? '';
        $slug = \Illuminate\Support\Str::slug($filename);

        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . e($filename) . '">';
                break;

            case 'name':
                echo '<strong style="color: #0073aa; font-size: 14px;">' . e($filename) . '</strong>';
                break;

            case 'status':
                echo '<div style="display: flex; gap: 8px; font-size: 14px; color: #666;">';
                
                // Icon Cron / Manual
                if (!empty($row->status['cron'])) {
                    echo '<i class="fa-regular fa-clock" tooltip="Tự động qua Cron"></i>';
                } else {
                    echo '<i class="fa-solid fa-user" tooltip="Tạo thủ công"></i>';
                }

                // 🟢 Icon Database (Xanh nếu có, Xám tro nếu không chứa DB)
                if (!empty($row->status['db'])) {
                    echo '<i class="fa-solid fa-database" style="color: #0073aa;" tooltip="Có bao gồm Database"></i>';
                } else {
                    echo '<i class="fa-solid fa-database" style="color: #ccc;" tooltip="Không có Database"></i>';
                }

                // Icon Cloud Sync
                if (!empty($row->status['cloud'])) {
                    echo '<i class="fa-solid fa-cloud" style="color: #28a745;" tooltip="Đã đồng bộ Đám mây"></i>';
                } else {
                    echo '<i class="fa-solid fa-cloud" style="color: #ccc;" tooltip="Chưa đồng bộ Đám mây"></i>';
                }
                
                echo '</div>';
                break;

            case 'size':
                echo '<code>' . e($row->size ?? 'N/A') . '</code>';
                break;

            case 'created_at':
                echo '<span style="font-size: 13px; color: #555;">' . e($row->created_at ?? '') . '</span>';
                break;

            case 'action':
                echo '<div class="row_action">';
                
                // Nút Tải xuống
                echo '<a href="' . admin_url(TAXONOMY, 'download', $filename) . '" class="btn-action action-edit" tooltip="Tải về file sao lưu" style="color: #ffffff;">';
                echo '<i class="fa-solid fa-download"></i>';
                echo '</a>';

                // Nút Phục hồi (Restore) - Đã đổi sang gọi hàm JS xử lý bất đồng bộ
                echo '<button class="btn-action action-restore" tooltip="Phục hồi dữ liệu" type="button" style="color: #ffffff;" 
                            onclick="triggerAsyncRestore(\'' . addslashes(e($filename)) . '\')">';
                echo '<i class="fa-solid fa-rotate-left"></i>';
                echo '</button>';

                // Nút Xóa (Delete)
                echo '<button class="btn-action action-delete" tooltip="Xóa bản sao lưu" type="button" 
                            onclick="if (confirm(\'Bạn có chắc muốn xóa bản sao lưu này?\')) {
                                document.getElementById(\'delete-form-' . $slug . '\').submit();
                            }">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa">';
                echo '</button>';

                echo '</div>';
                break;
        }
    }
}