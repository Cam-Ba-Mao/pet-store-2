<?php
namespace BmAdmin\Modules\User\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\User\Models\BmUser;

class UserTableHook {
    public static function init() {
        add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_post']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
    }

    public static function __views_edit_filter($views) {
        $key = 'role';
        $roles = [
            'administrator' => __('user::user.Quản lý'),
            'editor' => __('user::user.Biên tập viên'),
            'author' => __('admin::global.Tác giả'),
            'contributor' => __('user::user.Cộng tác viên'),
            'subscriber' => __('user::user.Thành viên đăng ký'),
        ];
        $currentRole = request($key, 'all');
        $pageCount = BmUser::count();
        if($pageCount) {
            $linkFilter = admin_url(TAXONOMY, 'index');
            $classCurrent = ($currentRole === 'all') ? 'current' : '';
            $views['all'] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, __('admin::global.Tất cả'), $pageCount);
            foreach ($roles as $roleKey => $label) {
                $count = BmUser::where('role_key', $roleKey)->count();
                if($count) {
                    $linkFilter = admin_url(TAXONOMY, 'index', [$key => $roleKey]);
                    $classCurrent = ((string)$currentRole === (string)$roleKey) ? 'current' : '';
                    $views[$roleKey] = sprintf(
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
                'user_login' => __('user::user.Tên người dùng'),
                'display_name' => __('user::user.Tên'),
                'user_email' => 'Email',
                'role_key' => __('user::user.Vai trò'),
                'user_status' => __('user::user.Trạng thái'),
            ],
            array_slice($columns, 3)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['user_login'] = 'user_login';
        $columns['role_key'] = 'role_key';
        $columns['user_status'] = 'user_status';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'suspend' => __('user::user.Đình chi'),
            'actived' => __('user::user.Kích hoạt'),
            'delete' => __('user::user.Xóa Người dùng'),
        ]);
        return $actions;
    }

    public static function restrict_manage_post($which) {
        if($which === 'top') {
            echo '<div class="actions bulkfilters">';

                echo '<select class="bm-form-control" name="new_role" id="new_role" label="' . __('user::user.Đổi thành ...') . '">';
                echo '<option value="0" selected>' . __('user::user.Đổi thành ...') . '</option>';
                echo '<option value="administrator">' . __('user::user.Quản lý') . '</option>';
                echo '<option value="editor">' . __('user::user.Biên tập viên') . '</option>';
                echo '<option value="author">' . __('admin::global.Tác giả') . '</option>';
                echo '<option value="contributor">' . __('user::user.Cộng tác viên') . '</option>';
                echo '<option value="subscriber">' . __('user::user.Thành viên đăng ký') . '</option>';
                echo '</select>';

                echo '<input class="bm-btn" type="submit" value="' . __('user::user.Thay đổi') . '">';
            echo '</div>';
        }
    }

    public static function manage_custom_column($column, $user_id, $user)
    {
        switch ($column) {
            case 'checkbox':
                if($user->id != session('user_id')) {
                    echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $user->id . '">';
                }
                break;

            case 'user_login':
                $editUrl = admin_url(TAXONOMY, 'edit', $user->id);
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo  e($user->user_login);
                echo '</a>';
                break;

            case 'display_name':
                echo e($user->display_name);
                break;

            case 'user_email':
                echo '<a href="mailto:' . $user->user_email . '">' . $user->user_email . '</a>';
                break;

            case 'role_key':
                echo $user->role->role_name ?? '—';
                break;

            case 'user_status':
                echo $user->user_status === 'active' ?  __('user::user.Đang hoạt động') : __('user::user.Đã đình chỉ');
                break;

            case 'action':
                $linkEdit = '';
                if($user->id == session('user_id')) {
                    $linkEdit = admin_url('profile');
                } else {
                    $linkEdit = admin_url(TAXONOMY, 'edit', $user->id);
                }

                echo '<div class="row_action">';
                
                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit" 
                            href="' . $linkEdit . '" 
                            tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                if($user->id != session('user_id')) {
                    if($user->user_status === 'active') {
                        // Nút "Chỉnh sửa"
                        $linkSuspend = admin_url(TAXONOMY, 'suspend', $user->id);
                        echo '<a class="btn-action action-publish" 
                                    href="' . $linkSuspend . '" 
                                    tooltip="Đình chỉ">';
                        echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-publish.svg') . '" alt="Xuất bản">';
                        echo '</a>';
                    } else {
                        // Nút "Kích hoạt"
                        $linkActived = admin_url(TAXONOMY, 'actived', $user->id);
                        echo '<a class="btn-action action-hidden" 
                                    href="' . $linkActived . '" 
                                    tooltip="Kích hoạt">';
                        echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-hidden.svg') . '" alt="Bản nháp">';
                        echo '</a>';
                    }
                    
                    // Nút "Xóa bỏ"
                    echo '<button class="btn-action action-delete" tooltip="Xóa bỏ" type="submit" 
                                onclick="event.preventDefault(); 
                                    if (do_delete(' . $user->id . ')) {
                                        document.getElementById(\'delete-form-' . $user->id . '\').submit();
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
        $column = 'user_login';
        return $column;
    }

    public static function post_index_row_actions($actions, $user_id, $user)
    {
        $editUrl = '';
        if($user->id == session('user_id')) {
            $editUrl = admin_url('profile');
        } else {
            $editUrl = admin_url(TAXONOMY, 'edit', $user->id);
        }

        $activedUrl = admin_url(TAXONOMY, 'actived', $user->id);
        $suppendUrl = admin_url(TAXONOMY, 'suspend', $user->id);
        $deleteUrl = admin_url(TAXONOMY, 'delete', $user->id);
        
        if($user->user_status === 'active') {
            if($user->id != session('user_id')) {
                $actions['suspend'] = '<li><a class="row-action row-action-suspend" href="' . $suppendUrl . '" style="color: #996800">Đình chỉ</a></li>';
            } 
        } else {
            $actions['activate'] = '<li><a class="row-action row-action-activate" href="' . $activedUrl . '" style="color: #46b450">Kích hoạt</a></li>';
        }

        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        if($user->id != session('user_id')) {
            $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault(); 
                                    if (do_delete(' . $user->id . ')) {
                                        document.getElementById(\'delete-form-' . $user->id . '\').submit();
                                    }">Xóa</a></li>';
        }
        
        return $actions;
    }
}