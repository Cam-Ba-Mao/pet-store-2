<?php
namespace BmContent\Plugins\BmSEO\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\URL;
use BmContent\Plugins\BmSEO\Models\RedirectModel;

class RedirectTableHook {

    public static function init() { 
        add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        // add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_post']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
    }
    
    public static function __views_edit_filter($views) {
        $key = 'is_active'; // cột dùng để lọc
        $status = [
            0 => __('Không sử dụng'),
            1 => __('Đang sử dụng'),
        ];
        $currentStatus = request($key, 'all');

        $pageCount = RedirectModel::count();
        if ($pageCount) {
            // Link 'Tất cả'
            $linkFilter = admin_url(TAXONOMY, 'index');
            $classCurrent = ($currentStatus === 'all') ? 'current' : '';
            $views['all'] = sprintf(
                '<a href="%s" class="%s">%s <span class="count">(%s)</span></a>',
                $linkFilter,
                $classCurrent,
                __('Tất cả'),
                $pageCount
            );

            // Các filter theo is_active = 0 hoặc 1
            foreach ($status as $statusValue => $label) {
                $count = RedirectModel::where($key, $statusValue)->count();
                if ($count) {
                    $linkFilter = admin_url(TAXONOMY, 'index', [$key => $statusValue]);
                    $classCurrent = ($currentStatus == $statusValue) ? 'current' : '';
                    $views[$statusValue] = sprintf(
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

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 1),
            [
                'old_url' => 'URL cũ',
                'new_url' => 'URL mới',
                'method' => 'Phương thức',
                'code' => 'Mã phản hồi',
                'display' => 'Tắt / Bật',
                'hit_count' => 'Số lần truy cập',
            ],
            array_slice($columns, 2)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['old_url'] = 'old_url';
        $columns['new_url'] = 'new_url';
        $columns['method'] = 'method';
        $columns['hit_count'] = 'hit_count';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'display' => 'Hiển thị',
            'hidden' => 'Ẩn',
            'delete' => 'Xóa',
        ]);
        return $actions;
    }

    public static function restrict_manage_post($which) {
        echo '<div class="actions bulkfilters">';

            echo '<select class="bm-form-control" name="new_role" id="new_role" label="Đổi thành…">';
            echo '<option value="0">Đổi thành…</option>';
            echo '<option value="administrator">Quản lý</option>';
            echo '<option value="editor">Biên tập viên</option>';
            echo '<option value="author">Tác giả</option>';
            echo '<option value="contributor">Cộng tác viên</option>';
            echo '<option value="subscriber">Thành viên đăng ký</option>';
            echo '</select>';

            echo '<input class="bm-btn" type="submit" value="Thay đổi">';
        echo '</div>';
    }

    public static function manage_custom_column($column, $redirect_id, $redirect)
    {
        $editUrl = admin_url(TAXONOMY. '/redirects', 'edit', $redirect->id);

        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $redirect->id . '">';
                break;

            case 'old_url':
                $oldUrl = $redirect->old_url === '' ? '/' : $redirect->old_url;
                // Giải mã URL-encoded ký tự lạ trước khi hiển thị
                $decodedOldUrl = urldecode($oldUrl);

                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo e($decodedOldUrl);
                echo '</a>';
                break;

            case 'new_url':
                // Giải mã URL-encoded ký tự lạ cho URL đích
                $decodedNewUrl = urldecode($redirect->new_url);

                echo e($decodedNewUrl);
                break;

            case 'method':
                echo e($redirect->method);
                break;

            case 'code':
                echo '<a class="bm-badge bg-red" href="#" style="font-size: 13px">' . $redirect->status_code . '</a>';
                break;
            
            case 'display':
               echo '<label class="switch">
                        <input type="checkbox"
                            name="display[' . $redirect->id . ']"
                            value="1"
                            onchange="do_check(' . $redirect->id . '); do_submit(\'' . ($redirect->is_active == 1 ? 'hidden' : 'display') . '\')"
                            ' . ($redirect->is_active == 1 ? 'checked="checked"' : '') . '>
                        <span class="slider round"></span>
                    </label>';
                break;
            
            case 'hit_count':
                echo e($redirect->hit_count);
                break;

            case 'date':
                echo $redirect->created_at ? $redirect->created_at->format('d/m/Y H:i') : '';
                break;

            case 'action':
                echo '<div class="row_action">';
                
                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit" 
                            href="' . $editUrl . '" 
                            tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                // Nút "Xóa bỏ"
                echo '<button class="btn-action action-delete" tooltip="Xóa bỏ" type="submit" 
                            onclick="event.preventDefault(); 
                                if (do_delete(' . $redirect->id . ')) {
                                    document.getElementById(\'delete-form-' . $redirect->id . '\').submit();
                                }">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                echo '</button>';

                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'old_url';
        return $column;
    }

    public static function post_index_row_actions($actions, $redirect_id, $redirect)
    {            
        $editUrl = admin_url(TAXONOMY. '/redirects', 'edit', $redirect->id);
        $viewUrl = URL::to($redirect->old_url);
        $deleteUrl = admin_url(TAXONOMY. '/redirects', 'delete', $redirect->id);
        
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';

        if($redirect->is_active == 1) {
            $actions['hidden'] = '<li><a class="row-action do-action row-action-hidden" href="#" onclick="do_check(' . $redirect->id . '); do_submit(\'hidden\')">Tắt Chuyển hướng</a></li>';
        } else {
            $actions['display'] = '<li><a class="row-action do-action row-action-display" href="#" onclick="do_check(' . $redirect->id . '); do_submit(\'display\')">Bật chuyển hướng</a></li>';
        }

        $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault();
            if (do_delete(' . $redirect->id . ')) {
                document.getElementById(\'delete-form-' . $redirect->id . '\').submit();
            }">Xóa</a></li>';

        $actions['view'] = '<li><a class="row-action row-action-view" href="' . $viewUrl . '" target="_blank">Xem</a></li>';
        
        return $actions;
    }
}