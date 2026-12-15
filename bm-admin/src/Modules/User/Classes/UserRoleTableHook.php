<?php
namespace BmAdmin\Modules\User\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\role\Models\BmRole;

class UserRoleTableHook {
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
                'title' => 'Tên nhóm',
                'role' => 'Vai trò',
                'permission' => 'Quyền hạn',
            ],
            array_slice($columns, 3)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        // $columns['role_login'] = 'role_login';
        // $columns['role_key'] = 'role_key';
        // $columns['role_status'] = 'role_status';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa vai trò',
        ]);
        return $actions;
    }

    public static function manage_custom_column($column, $role_id, $role)
    {
        switch ($column) {
            case 'checkbox':
                if(!$role->is_default) {
                    echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $role->id . '">';
                }
                break;

            case 'title':
                $editUrl = admin_url(TAXONOMY, 'edit', $role->id);
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo  e($role->role_name);
                echo '</a>';
                break;

            case 'role':
                echo e($role->role_key);
                break;
            
            case 'permission':
                echo '<a href="' . admin_url(PAGENOW, 'permission', ['role' => $role->role_key]) . '">Cập nhật quyền ['. $role->role_key .']</a>';
                break;

            case 'action':
                $linkEdit = admin_url('role', 'edit', $role->id);

                echo '<div class="row_action">';
                
                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit" 
                            href="' . $linkEdit . '" 
                            tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                if(!$role->is_default) {
                    
                    // Nút "Xóa bỏ"
                    echo '<button class="btn-action action-delete" tooltip="Xóa bỏ" type="submit" 
                                onclick="event.preventDefault(); 
                                    if (do_delete(' . $role->id . ')) {
                                        document.getElementById(\'delete-form-' . $role->id . '\').submit();
                                    }">';
                    echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                    echo '</button>';
                }

                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'title';
        return $column;
    }

    public static function post_index_row_actions($actions, $role_id, $role)
    {
        $editUrl = admin_url(TAXONOMY, 'edit', $role->id);
        
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';

        if(!$role->is_default) {
            $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault(); 
                                    if (do_delete(' . $role->id . ')) {
                                        document.getElementById(\'delete-form-' . $role->id . '\').submit();
                                    }">Xóa</a></li>';
        }
        
        return $actions;
    }
}