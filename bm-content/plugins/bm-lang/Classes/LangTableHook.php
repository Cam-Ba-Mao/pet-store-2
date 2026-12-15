<?php
namespace BmContent\Plugins\BmLang\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class LangTableHook
{   
    public static function init() {
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
    }

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 1),
            [
                'name'    => 'Tên ngôn ngữ',
                'code' => 'Mã',
                'locale' => 'Vùng miền',
                'icon' => 'Icon',
                'default'   => 'Ngôn ngữ gốc',
                'status'   => 'Trạng thái',
                'date'     => 'Thời gian',      
            ],
            array_slice($columns, 3)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['title'] = 'title';
        $columns['status'] = 'status';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa',
        ]);
        return $actions;
    }

    public static function manage_custom_column($column, $lang_id, $lang)
    {
        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $lang_id. '">';
                break;

            case 'name':
                $editUrl = admin_url(TAXONOMY, 'edit', $lang->id);
                echo '<a class="title-link-edit" style="font-weight:bold;" href="' . $editUrl . '">';
                echo e($lang->name) ?: 'Chưa đặt tên nhóm';
                echo '</a>';
                break;
                
            case 'code':
                echo $lang->code ?? '-';
                break;

            case 'locale':
                echo $lang->locale ?? '-';
                break;

            case 'icon':
                echo '<img src="'.plugin_url('bm-lang/assets/images/flags/').$lang->icon.'" width="16" height="11" alt="'.$lang->code.'">';
                break;
            
            case 'default':
                if ($lang->is_default == 1) {
                    echo 'Mặc định';
                } else {
                    echo '-';
                }
                break;
            
            case 'status':
                if ($lang->status == 1) {
                    echo '<span style="background: #e2f6ed; color: #15803d; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;">Hoạt động</span>';
                } else {
                    echo '<span style="background: #fde8e8; color: #9b1c1c; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;">Tạm ngưng</span>';
                }
                break;
            
            case 'date':
                echo $lang->updated_at ?? '-';
                break;
            
            case 'action':
                echo '<div class="row_action">';
                    echo '<a class="btn-action action-edit bg-blue" href="' . admin_url(TAXONOMY, 'edit', $lang->id) . '" tooltip="Chỉnh sửa">';
                    echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                    echo '</a>';

                    echo '<a class="btn-action action-delete bg-red" href="' . admin_url(TAXONOMY, 'delete', $lang->id) . '" tooltip="Xóa bỏ"
                            onclick="event.preventDefault(); 
                                if(confirm(\'Bạn có chắc chắn muốn xóa ngôn ngữ này vĩnh viễn?\')) {
                                    document.getElementById(\'delete-form-' . $lang->id . '\').submit();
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
        return 'name'; 
    }

    public static function post_index_row_actions($actions, $lang_id, $lang)
    {
        $editUrl = admin_url(TAXONOMY, 'edit', $lang->id);

        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault();
                                    if (confirm(\'Xóa ngôn ngữ này?\')) {
                                        document.getElementById(\'delete-form-' . $lang->id . '\').submit();
                                    }">Xóa</a></li>';
        return $actions;
    }
}