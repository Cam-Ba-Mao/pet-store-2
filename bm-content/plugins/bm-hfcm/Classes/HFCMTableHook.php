<?php
namespace BmContent\Plugins\BMHFCM\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class HFCMTableHook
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
                'name' => 'Tên',
                'location' => 'Vị trí',
                'status' => 'Trạng thái',
                'created_by' => 'Tác giả',
                'created_at' => 'Ngày tạo',
                'updated_at' => 'Ngày cập nhập',
            ],
            array_slice($columns, 3)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['created_at'] = 'created_at';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa',
        ]);
        return $actions;
    }

    public static function manage_custom_column($column, $data_id, $data)
    {
        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $data->id . '">';
                break;

            case 'name':
                $editUrl = admin_url(TAXONOMY, 'edit', $data->id);
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo  e($data->name ?? '');
                echo '</a>';
                break;

            case 'location':
                echo e($data->location);
                break;

            case 'status':
                echo '<label class="switch">
                        <input type="checkbox"
                            name="status[' . $data->id . ']"
                            value="1"
                            onchange="do_check(' . $data->id . '); do_submit(\'' . ($data->status == 'active' ? 'inactive' : 'active') . '\')"
                            ' . ($data->status == 'active' ? 'checked="checked"' : '') . '>
                        <span class="slider round"></span>
                    </label>';

                break;
            
            case 'created_by':
                echo e($data->created_by);
                break;

            case 'created_at':
                echo e($data->created_at);
                break;
            
            case 'updated_at':
                echo e($data->updated_at);
                break;
            
            case 'action':
                $linkEdit = admin_url(TAXONOMY, 'edit', $data->id);

                echo '<div class="row_action">';
                
                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit bg-blue" 
                            href="' . $linkEdit . '" 
                            tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                // Nút "Xóa bỏ"
                echo '<button class="btn-action action-delete" tooltip="Xóa bỏ" type="submit" 
                            onclick="event.preventDefault(); 
                                if (do_delete(' . $data->id . ')) {
                                    document.getElementById(\'delete-form-' . $data->id . '\').submit();
                                }">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                echo '</button>';

                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'name';
        return $column;
    }

    public static function post_index_row_actions($actions, $data_id, $data)
    {            
        $editUrl = admin_url(TAXONOMY, 'edit', $data->id);
        $deleteUrl = admin_url(TAXONOMY, 'delete', $data->id);
        
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault();
            if (do_delete(' . $data->id . ')) {
                document.getElementById(\'delete-form-' . $data->id . '\').submit();
            }">Xóa</a></li>';
        
        return $actions;
    }
}
