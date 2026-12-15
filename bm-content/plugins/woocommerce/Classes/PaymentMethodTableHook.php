<?php
namespace BmContent\Plugins\Woocommerce\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
    
use BmContent\Plugins\Woocommerce\Models\ProductModel;

class PaymentMethodTableHook {
    
    public static function init() {
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        // add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_post']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
        // add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
    }

    public static function __views_edit_filter($views) {
        $key = 'status';
        $status = [
            'publish' => __('Đã xuất bản'),
            'draft' => __('Bản nháp'),
            'trash' => __('Thùng rác')
        ];
        $currentStatus = request($key, 'all');
        $postCount = ProductModel::count();
        if($postCount) {
            $linkFilter = admin_url(TAXONOMY, 'index');
            $classCurrent = ($currentStatus === 'all') ? 'current' : '';
            $views['all'] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, __('Tất cả'), $postCount);
            foreach ($status as $status => $label) {
                $count = ProductModel::where($key, $status)->count();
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
                'sort_order' => 'Thứ tự',
                'code' => 'Code',
                'name' => 'Tên hiển thị',
                'description' => 'Mô tả',
                'enabled' => 'Bật / Tắt',
                'icon' => 'Icon',
                // 'settings' => 'Cài đặt',
            ],
            array_slice($columns, 2)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['name'] = 'name';
        // $columns['categories'] = 'categories';
        // $columns['lang'] = 'lang';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa',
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

    public static function manage_custom_column($column, $payment_method_id, $paymentMethod) {
        switch ($column) {
            case 'checkbox':
                if(!$paymentMethod->is_default) {
                    echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $payment_method_id . '">';
                }
                break;
            
            case 'sort_order':
                echo '<input class="bm-form-control menu-order" type="text" name="orders['. $paymentMethod->id .']" value="'. $paymentMethod->sort_order .'" autocomplete="off" onkeypress="return is_num(event)" onchange="do_check('. $paymentMethod->id .')">';
                break;

            case 'code':
                echo $paymentMethod->code ?? "";
                break;

            case 'name':
                $editUrl = admin_url(TAXONOMY, 'edit', $paymentMethod->id);
                // Link tiêu đề
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo e($paymentMethod->name);
                echo '</a>';
                break;   
            
            case 'description':
                echo $paymentMethod->description ?? "";
                break;
            
            case 'enabled':
                echo '<label class="switch">
                        <input type="checkbox" 
                            name="display['. $paymentMethod->id .']" 
                            value="1" 
                            onchange="do_check('. $paymentMethod->id .'); do_submit('. ($paymentMethod->enabled == 1 ? '\'hidden\'' : '\'display\'') .')" 
                            '. ($paymentMethod->enabled == 1 ? 'checked="checked"' : '') .'>
                        <span class="slider round"></span>
                    </label>';
                break;

            case 'icon':
                echo '<img src="'.($paymentMethod->icon ? upload_url($paymentMethod->icon) : upload_url('no-thumbnail.png')).'" width="50" alt="">';
                break;

            case 'settings':
                if(!empty($paymentMethod->settings) && is_array($paymentMethod->settings)) {
                    echo '<ul>';
                    foreach ($paymentMethod->settings as $key => $value) {
                        echo '<li>'. $key .': '. $value .'</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<em>Khong co cai dat</em>';
                }
                break;

            case 'date':
                echo $paymentMethod->created_at->format('d/m/Y H:i');
                break;

            case 'action':
                echo '<div class="row_action">';

                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit" href="' . admin_url(TAXONOMY, 'edit', $paymentMethod->id) . '" tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                if(!$paymentMethod->is_default) {
                    echo '<a class="btn-action action-delete" href="' . admin_url(TAXONOMY, 'delete', $paymentMethod->id) . '" tooltip="Xóa bỏ"
                            onclick="event.preventDefault(); 
                                if(confirm(\'Bạn sắp Xóa sản phẩm này vĩnh viễn?\\nHành động này không thể hoàn tác\')) {
                                    document.getElementById(\'delete-form-' . $paymentMethod->id . '\').submit();
                                }">';
                    echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                    echo '</a>';
                }
                
                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'name';
        return $column;
    }

    public static function post_index_row_actions($actions, $payment_method_id, $paymentMethod)
    {
        $editUrl = admin_url(TAXONOMY, 'edit', $paymentMethod->id);
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        if(!$paymentMethod->is_default) {
            $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault(); 
                                    if (do_delete(' . $paymentMethod->id . ')) {
                                        document.getElementById(\'delete-form-' . $paymentMethod->id . '\').submit();
                                    }">Xóa</a></li>';
        }
        return $actions;
    }
}