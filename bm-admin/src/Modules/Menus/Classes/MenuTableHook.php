<?php
namespace BmAdmin\Modules\Menus\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Menus\Models\MenuModel;

class MenuTableHook {

    public static function init() {
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_post']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
    }

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 1),
            [
                'order' => 'Thứ tự',
                'title' => 'Tiêu đề',
                // 'menu_icon' => 'Icon',
                'slug' => 'Slug',
                'parent' => 'Menu cha',
                'status' => 'Trạng thái',
            ],
            array_slice($columns, 3)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['title'] = 'title';
        $columns['slug'] = 'slug';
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
        if ($which === 'top') {
            
            echo '<div class="actions bulkfilters">';

            // 🌟 BỔ SUNG: Giữ lại query string `lang` nếu có trên URL
            $currentLang = request('lang', 'vi');
            if ($currentLang) {
                echo '<input type="hidden" name="lang" value="' . e($currentLang) . '">';
            }
            
            // 1. Dropdown Location
            // $themeLocation = apply_filters('menu_locations');
            // echo '<select class="bm-form-control" id="location" name="location" onchange="this.form.submit()">';
            // foreach ($themeLocation as $index => $locationName) {
            //     // Kiểm tra xem request('location') có bằng $index không, mặc định là 'header'
            //     $selected = (isset($_GET['location']) ? $_GET['location'] : 'header') == $index ? 'selected' : '';
            //     echo '<option value="' . $index . '" ' . $selected . '>' . $locationName . '</option>';
            // }
            // echo '</select>'; // Đóng thẻ select đúng chỗ
            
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

            case 'order':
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

            // case 'menu_icon':
            //     if ($menu->icon) {
            //         echo '<img src="' . upload_url($menu->icon) . '" width="50" alt="">';
            //     } else {
            //         echo '—';
            //     }
            //     break;

            case 'slug':
                echo e($menu->slug);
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
                $checked = $menu->active ? 'checked' : '';
                echo '<label class="switch">
                        <input type="checkbox" 
                            name="display['. $menu->id .']" 
                            value="1" 
                            onchange="do_check('. $menu->id .'); do_submit('. ($menu->active ? '\'hidden\'' : '\'display\'') .')" 
                            '. $checked .'>
                        <span class="slider round"></span>
                    </label>';
                break;

            case 'action':
                echo '<span><div class="row_action">';
                
                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit" 
                            href="' . admin_url(TAXONOMY, 'edit', $menu->id) . '" 
                            tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                // ==================== BỔ SUNG NÚT DUPLICATE ====================
                $duplicateUrl = admin_url(TAXONOMY, 'duplicate', $menu->id); // Hoặc đường dẫn đến hàm xử lý duplicate của bạn
                echo '<a class="btn-action action-duplicate" 
                            href="' . $duplicateUrl . '" 
                            tooltip="Nhân bản">';
                // Bạn có thể thay icon-duplicate.svg bằng icon tương ứng trong thư mục của bạn
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-duplicate.svg') . '" alt="Nhân bản">';
                echo '</a>';
                // ==============================================================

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