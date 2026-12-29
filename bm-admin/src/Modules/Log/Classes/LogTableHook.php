<?php
namespace BmAdmin\Modules\Log\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Menus\Models\MenuModel;

class LogTableHook {
    public static function init() {
        // add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        // add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_post']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        // add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        // add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
    }

    public static function __views_edit_filter($views) {
        $key = 'status';
        $status = [
            'pending' => __('Chờ xử lý'),
            'processing' => __('Đang xử lý'),
            'completed' => __('Hoàn thành'),
            'cancelled' => __('Đã hủy'),
        ];
        $currentStatus = request($key, 'all');
        $postCount = OrderModel::count();
        if($postCount) {
            $linkFilter = admin_url(TAXONOMY, 'index');
            $classCurrent = ($currentStatus === 'all') ? 'current' : '';
            $views['all'] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, __('Tất cả'), $postCount);
            foreach ($status as $status => $label) {
                $count = OrderModel::where($key, $status)->count();
                if($count) {
                    $linkFilter = admin_url(TAXONOMY, 'index', [$key => $status]);
                    $classCurrent = ($currentStatus === $status) ? 'current' : '';
                    $views[$status] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, $label, $count);
                }
            }
        }
        
        return apply_filters('views_edit-'.TYPENOW, $views);
    }

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 1),
            [
                'username' => 'Người dùng thao tác',
                'page' => 'Trang',
                'actions' => 'Hành động',
                'name_id' => 'ID',
                'ip_address' => 'IP',                  
                'created_at' => 'Thời gian',                  
            ],
            array_slice($columns, 3)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['username'] = 'username';
        $columns['page'] = 'page';
        $columns['created_at'] = 'created_at';
        $columns['ip_address'] = 'ip_address';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa Log',
        ]);
        return $actions;
    }

    public static function restrict_manage_post($which) {
        if ($which === 'top') {
            
            echo '<div class="actions bulkfilters">';
            
            // 1. Dropdown Location
            $themeLocation = apply_filters('menu_locations');
            echo '<select class="bm-form-control" id="location" name="location" onchange="this.form.submit()">';
            foreach ($themeLocation as $index => $locationName) {
                // Kiểm tra xem request('location') có bằng $index không, mặc định là 'header'
                $selected = (isset($_GET['location']) ? $_GET['location'] : 'header') == $index ? 'selected' : '';
                echo '<option value="' . $index . '" ' . $selected . '>' . $locationName . '</option>';
            }
            echo '</select>'; // Đóng thẻ select đúng chỗ

            // 2. Dropdown Lang
            $currentLang = isset($_GET['lang']) ? $_GET['lang'] : 'vi';
            echo '<select class="bm-form-control" id="lang" name="lang" onchange="this.form.submit()">
                    <option value="vi" ' . ($currentLang == 'vi' ? 'selected' : '') . '>Tiếng Việt</option>
                    <option value="en" ' . ($currentLang == 'en' ? 'selected' : '') . '>English</option>
                </select>'; // Thêm dấu chấm phẩy ở đây

            echo '</div>';
        }
    }

    public static function manage_custom_column($column, $log_id, $log)
    {
        switch ($column) {
            case 'checkbox':
                echo '<span>';
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $log_id. '">';
                echo '</span>';
                break;

            case 'username':
                echo e($log->username);
                break;
            
            case 'page':
                echo e($log->page);
                break;
            
            case 'actions':
                echo e($log->action);
                break;

            case 'name_id':
                echo e($log->name_id);
                break;

            case 'created_at':
                echo \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s');
                break;

            case 'ip_address':
                echo e($log->ip_address);
                break;

            case 'action':
                if ($log->created_at >= \BmAdmin\Modules\Log\Controllers\LogController::deletableBefore()->toDateTimeString()) break;

                echo '<div class="row_action">';

                echo '<a class="btn-action action-delete" href="' . admin_url(TAXONOMY, 'delete', $log->id) . '" tooltip="Xóa bỏ"
                        onclick="event.preventDefault(); 
                            if(confirm(\'Bạn sắp xóa dòng nhật ký này vĩnh viễn?\\nHành động này không thể hoàn tác\')) {
                                document.getElementById(\'delete-form-' . $log->id . '\').submit();
                            }">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                echo '</a>';

                echo '</div>';
                
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'customer_name';
        return $column;
    }

    public static function post_index_row_actions($actions, $menu_id, $menu)
    {
        $editUrl = admin_url(TAXONOMY, 'edit', $menu->id);
        $deleteUrl = admin_url(TAXONOMY, 'delete', $menu->id);

        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['delete'] = '<li><a class="row-action row-action-delete" href="' . $deleteUrl . '" onclick="event.preventDefault();
                                if (do_delete(' . $menu->id . ')) {
                                    document.getElementById("delete-form-' . $menu->id . '").submit();
                                }">Xóa</a></li>';
        return $actions;
    }
}