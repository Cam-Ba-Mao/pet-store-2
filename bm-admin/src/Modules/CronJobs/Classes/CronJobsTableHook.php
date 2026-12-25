<?php
namespace BmAdmin\Modules\CronJobs\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\CronJobs\Models\CronJobsModel;

class CronJobsTableHook 
{
    public static function init() 
    {
        add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'], 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
    }

    /**
     * Bộ lọc trạng thái trên đầu bảng (Tất cả / Hoạt động / Tạm dừng)
     */
    public static function __views_edit_filter($views) 
    {
        $key = 'status';
        $statuses = [
            'active' => __('Hoạt động'),
            'paused' => __('Tạm dừng'),
        ];
        
        $currentStatus = request($key, 'all');
        $totalCount = CronJobsModel::count();

        if ($totalCount) {
            $linkFilter = admin_url(TAXONOMY, 'index');
            $classCurrent = ($currentStatus === 'all') ? 'current' : '';
            $views['all'] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, __('Tất cả'), $totalCount);

            foreach ($statuses as $statusKey => $label) {
                $count = CronJobsModel::where('status', $statusKey)->count();
                if ($count) {
                    $linkFilter = admin_url(TAXONOMY, 'index', [$key => $statusKey]);
                    $classCurrent = ((string)$currentStatus === (string)$statusKey) ? 'current' : '';
                    $views[$statusKey] = sprintf(
                        '<a href="%s" class="%s">%s <span class="count">(%s)</span></a>',
                        $linkFilter,
                        $classCurrent,
                        $label,
                        $count
                    );
                }
            }
        }
        
        return apply_filters('views_edit-'.TYPENOW, $views);
    }

    /**
     * Khai báo danh sách các cột
     */
    public static function manage_columns($columns) 
    {
        return [
            'checkbox'     => '<input type="checkbox" name="checkall">',
            'title'        => 'Tên tác vụ',
            'hook'         => 'Hook Name',
            'plugin'       => 'Plugin / Module',
            'schedule'     => 'Chu kỳ chạy',
            'last_run'     => 'Chạy lần cuối',
            'next_run'     => 'Lần chạy tới',
            'status'       => 'Trạng thái',
            'action'       => 'Thao tác',
        ];
    }

    /**
     * Khai báo các cột cho phép sắp xếp
     */
    public static function manage_sortable_columns($columns) 
    {
        $columns['title']    = 'title';
        $columns['schedule'] = 'schedule';
        $columns['last_run'] = 'last_run';
        $columns['next_run'] = 'next_run';
        $columns['status']   = 'status';
        return $columns;
    }

    /**
     * Đăng ký tác vụ hàng loạt (Bulk Actions)
     */
    public static function bulk_actions($actions) 
    {
        return array_merge($actions, [
            'active'  => 'Kích hoạt',
            'paused'  => 'Tạm dừng',
            'run_now' => 'Chạy ngay lập tức',
            'delete'  => 'Xoá',
        ]);
    }

    /**
     * Render dữ liệu cho từng cột
     */
    public static function manage_custom_column($column, $cron_id, $cron)
    {
        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $cron->id . '">';
                break;

            case 'title':
                echo '<strong>' . e($cron->title) . '</strong>';
                break;

            case 'hook':
                echo '<code style="color: var(--bm-admin-theme-color); background: #f0f0f1; padding: 2px 6px; border-radius: 3px;">' . e($cron->hook) . '</code>';
                break;

            case 'plugin':
                echo '<span class="bm-badge" style="background:#f0f0f1; border:1px solid #c3c4c7; color:#2c3338; padding:3px 8px; border-radius:3px; white-space: nowrap;">' . e($cron->plugin ?? 'Hệ thống') . '</span>';
                break;

            case 'schedule':
                $schedules = CronJobsModel::$schedules;
                
                echo '<select class="bm-form-control" onchange="submitCronSchedule(' . $cron->id . ', this.value)">';
                foreach ($schedules as $key => $item) {
                    $selected = ($cron->schedule === $key) ? 'selected' : '';
                    echo '<option value="' . e($key) . '" ' . $selected . '>' . e($item['name']) . '</option>';
                }
                echo '</select>';
                break;

            case 'last_run':
                echo $cron->last_run ? \Carbon\Carbon::parse($cron->last_run)->format('d/m/Y H:i:s') : '<em>Chưa chạy</em>';
                break;
            
            case 'next_run':
                $nextRunVal = $cron->next_run ? \Carbon\Carbon::parse($cron->next_run)->format('d/m/Y H:i') : '';
                $isPast = $cron->next_run ? \Carbon\Carbon::parse($cron->next_run)->isPast() : false;
                $style = ($isPast && $cron->status === 'active') ? 'border-color: #d63638; color: #d63638; font-weight: bold;' : '';
                
                echo '<input type="text" class="bm-form-control initDatepicker" data-time="true" value="' . e($nextRunVal) . '" placeholder="Chọn thời gian" style="width: 150px; ' . $style . '" onchange="submitCronNextRun(' . $cron->id . ', this.value)">';
                break;

            case 'status':
                if ($cron->status === 'active') {
                    echo '<span style="color: #46b450; font-weight: 600;">Đang hoạt động</span>';
                } else {
                    echo '<span style="color: #dba617; font-weight: 600;">Đã tạm dừng</span>';
                }
                break;

            case 'action':
                $linkRun    = admin_url(TAXONOMY, 'action', 'run_now/' . $cron->id);
                $linkToggle = admin_url(TAXONOMY, 'action', 'toggle/' . $cron->id);
                $linkDelete = admin_url(TAXONOMY, 'action', 'delete/' . $cron->id);

                echo '<div class="row_action" style="display: flex; gap: 5px;">';
                
                // Nút "Chạy ngay" (FontAwesome Play Icon)
                echo '<a class="btn-action action-run" href="' . $linkRun . '" tooltip="Chạy ngay lập tức" onclick="return confirm(\'Bạn có chắc muốn chạy ngay tác vụ này?\')">';
                echo '<i class="fa fa-play"></i>';
                echo '</a>';

                // Nút "Bật / Tắt" (FontAwesome Pause / Check Icon)
                if ($cron->status === 'active') {
                    echo '<a class="btn-action action-pause" href="' . $linkToggle . '" tooltip="Tạm dừng">';
                    echo '<i class="fa fa-pause"></i>';
                    echo '</a>';
                } else {
                    echo '<a class="btn-action action-active" href="' . $linkToggle . '" tooltip="Kích hoạt">';
                    echo '<i class="fa fa-check"></i>';
                    echo '</a>';
                }

                // Nút "Xoá"
                echo '<a class="btn-action action-delete" href="' . $linkDelete . '" tooltip="Xoá tác vụ" onclick="return confirm(\'Bạn có chắc muốn xoá tác vụ này?\')">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                echo '</a>';

                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        return 'title';
    }

    /**
     * Các liên kết ẩn hiện khi rê chuột vào tiêu đề
     */
    public static function post_index_row_actions($actions, $cron_id, $cron)
    {
        $runUrl    = admin_url(TAXONOMY, 'action', 'run_now/' . $cron->id);
        $toggleUrl = admin_url(TAXONOMY, 'action', 'toggle/' . $cron->id);
        $deleteUrl = admin_url(TAXONOMY, 'action', 'delete/' . $cron->id);

        $actions['run_now'] = '<li><a class="row-action" href="' . $runUrl . '" onclick="return confirm(\'Bạn có chắc muốn chạy ngay tác vụ này?\')">Chạy ngay</a></li>';
        
        if ($cron->status === 'active') {
            $actions['toggle'] = '<li><a class="row-action" href="' . $toggleUrl . '" style="color: #dba617">Tạm dừng</a></li>';
        } else {
            $actions['toggle'] = '<li><a class="row-action" href="' . $toggleUrl . '" style="color: #46b450">Kích hoạt</a></li>';
        }
                
        $actions['delete'] = '<li><a class="row-action row-action-delete" href="' . $deleteUrl . '" onclick="return confirm(\'Bạn có chắc muốn xoá tác vụ này?\')">Xoá</a></li>';

        return $actions;
    }
}