<?php
namespace BmContent\Plugins\BmCustomFields\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class ACFTableHook
{   
    public static function init() {
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
    }

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 1),
            [
                'title'    => 'Tên nhóm cấu hình', // Đổi từ 'page' thành 'title'
                'template' => 'Template áp dụng',  // Tên template được map
                'status'   => 'Trạng thái',
                'date'     => 'Thời gian',      
            ],
            array_slice($columns, 3)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['title'] = 'title';
        $columns['template'] = 'field_type'; // Tên cột chuẩn trong bảng bm_cf_groups
        $columns['date'] = 'updated_at';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa',
        ]);
        return $actions;
    }

    public static function manage_custom_column($column, $acf_id, $acf)
    {
        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $acf_id. '">';
                break;

            case 'title': // Hiển thị tên nhóm cấu hình ACF và gắn link Edit
                $editUrl = admin_url(TAXONOMY, 'edit', $acf->id);
                echo '<a class="title-link-edit" style="font-weight:bold;" href="' . $editUrl . '">';
                echo e($acf->title) ?: 'Chưa đặt tên nhóm';
                echo '</a>';
                break;
                
            case 'template': // Hiển thị template mà nhóm này áp dụng
                echo '<code style="background:#f4f5f7; padding:2px 6px; border-radius:4px;">' . e($acf->field_type ?? '-') . '</code>';
                break;
            
            case 'status':
                if ($acf->status == 1) {
                    echo '<span style="background: #e2f6ed; color: #15803d; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;">Hoạt động</span>';
                } else {
                    echo '<span style="background: #fde8e8; color: #9b1c1c; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;">Tạm ngưng</span>';
                }
                break;
            
            case 'date':
                echo $acf->updated_at ?? '-';
                break;
            
            case 'action':
                echo '<div class="row_action">';
                    echo '<a class="btn-action action-edit bg-blue" href="' . admin_url(TAXONOMY, 'edit', $acf->id) . '" tooltip="Chỉnh sửa">';
                    echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                    echo '</a>';

                    echo '<a class="btn-action action-delete bg-red" href="' . admin_url(TAXONOMY, 'delete', $acf->id) . '" tooltip="Xóa bỏ"
                            onclick="event.preventDefault(); 
                                if(confirm(\'Bạn có chắc chắn muốn xóa nhóm cấu hình này vĩnh viễn?\\nHành động này không ảnh hưởng đến nội dung bài viết.\')) {
                                    document.getElementById(\'delete-form-' . $acf->id . '\').submit();
                                }">';
                    echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                    echo '</a>';
                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        // Chuyển hàng hover action (Sửa | Xóa nhỏ dưới text) sang cột 'title' thay vì cột 'page' cũ
        return 'title'; 
    }

    public static function post_index_row_actions($actions, $acf_id, $acf)
    {
        $editUrl = admin_url(TAXONOMY, 'edit', $acf->id);

        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault();
                                    if (confirm(\'Xóa nhóm cấu hình này?\')) {
                                        document.getElementById(\'delete-form-' . $acf->id . '\').submit();
                                    }">Xóa</a></li>';
        return $actions;
    }
}