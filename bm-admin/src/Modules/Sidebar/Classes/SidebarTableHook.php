<?php
namespace BmAdmin\Modules\Sidebar\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class SidebarTableHook {
    public static function init() {
        // add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        // add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_post']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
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
                'menu_order' => 'Thứ tự',
                'title' => 'Tiêu đề',
                'menu_icon' => 'Icon',
                'slug' => 'Slug',
                'parent' => 'Menu cha',
                'status' => 'Trạng thái',
            ],
            array_slice($columns, 3)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['menu_order'] = 'order_code';
        $columns['title'] = 'title';
        $columns['slug'] = 'slug';
        $columns['status'] = 'status';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'update' => 'Cập nhập',
            'display' => 'Hiển thị',
            'hidden' => 'Tạm ẩn',
            'delete' => 'Xóa Menu',
        ]);
        return $actions;
    }

    public static function restrict_manage_post($which) {
        
        if($which === 'top') {
            $categories = admin_context('categories'); 
            echo '<div class="actions bulkfilters">';
                echo '<select class="bm-form-control" name="cat_id" id="cat_id">';
                echo '<option value="" selected="selected">Tất cả chuyên mục</option>';
                if (!empty($categories)) {
                    foreach ($categories as $category) {
                        $selected = request('cat_id') == $category->id ? 'selected' : '';
                        echo "<option value='{$category->id}' {$selected}>{$category->title}</option>";
                    }
                }
                echo '</select>';

                echo '<select class="bm-form-control" name="filter_date" id="filter_date">';
                echo '<option value="">Tất cả các ngày</option>';
                echo '<option value="today" '.(request('filter_date') == 'today' ? 'selected' : '').'>Hôm nay</option>';
                echo '<option value="yesterday" '.(request('filter_date') == 'yesterday' ? 'selected' : '').'>Hôm qua</option>';
                echo '<option value="this_week" '.(request('filter_date') == 'this_week' ? 'selected' : '').'>Tuần này</option>';
                echo '<option value="this_month" '.(request('filter_date') == 'this_month' ? 'selected' : '').'>Tháng này</option>';
                echo '<option value="7_days_ago" '.(request('filter_date') == '7_days_ago' ? 'selected' : '').'>7 ngày trước</option>';
                echo '<option value="30_days_ago" '.(request('filter_date') == '30_days_ago' ? 'selected' : '').'>30 ngày gần đây</option>';
                echo '<option value="90_days_last" '.(request('filter_date') == '90_days_last' ? 'selected' : '').'>90 ngày gần đây</option>';
                echo '</select>';

                echo '<input class="bm-btn" type="submit" name="filter" value="Lọc">';
            echo '</div>';
        }
    }

    public static function manage_custom_column($column, $menu_id, $menu)
    {
        switch ($column) {
            case 'checkbox':
                echo '<span>';
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $menu->id . '">';
                echo '</span>';
                break;

            case 'menu_order':
                echo '<span>';
                echo str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $menu->level);
                if ($menu->level) {
                    echo '<img src="' . bm_admin_directory_uri("html/dist/images/row-sub.gif") . '" alt="">';
                }
                echo '<input class="bm-form-control menu-order" type="text" 
                            name="orders[' . $menu->id . ']" 
                            value="' . e($menu->menu_order) . '" 
                            autocomplete="off" 
                            onkeypress="return is_num(event)" 
                            onchange="do_check(' . $menu->id . ')">';
                echo '</span>';
                break;

            case 'title':
                echo '<span>';
                $editUrl = admin_url(TAXONOMY, 'edit', $menu->id);
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo str_repeat('— ', $menu->level) . e($menu->title);
                echo '</a>';
                echo '</span>';
                break;

            case 'menu_icon':
                if ($menu->icon) {
                    echo $menu->icon;
                } else {
                    echo '—';
                }
                break;

            case 'slug':
                echo e($menu->route);
                break;

            case 'parent':
                $parentTitle = '---';
                if ($menu->parent_id) {
                    $parent = $menu->firstWhere('id', $menu->parent_id);
                    $parentTitle = $parent ? e($parent->title) : '---';
                }
                echo $parentTitle;
                break;

            case 'status':
                echo $menu->active ? 'Hiện' : 'Ẩn';
                break;

            case 'action':
                echo '<span><div class="row_action">';
                
                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit" 
                            href="' . admin_url(TAXONOMY, 'edit', $menu->id) . '" 
                            tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                // Nút "Xóa bỏ"
                echo '<button class="btn-action action-delete" tooltip="Xóa bỏ" type="submit" 
                            onclick="event.preventDefault(); 
                                if (do_delete(' . $menu->id . ')) {
                                    document.getElementById(\'delete-form-' . $menu->id . '\').submit();
                                }">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                echo '</button>';

                echo '</div></span>';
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
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault(); 
                                    if (do_delete(' . $menu->id . ')) {
                                        document.getElementById(\'delete-form-' . $menu->id . '\').submit();
                                    }">Xóa</a></li>';
        return $actions;
    }
}