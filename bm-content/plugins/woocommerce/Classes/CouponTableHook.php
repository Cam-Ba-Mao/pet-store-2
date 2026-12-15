<?php
namespace BmContent\Plugins\Woocommerce\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
use BmContent\Plugins\Woocommerce\Models\ProductModel;

class CouponTableHook {
    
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
            array_slice($columns, 0, 2),
            [
                'title' => 'Chương trình',
                'code' => 'Mã Coupon',
                'discount_type' => 'Kiểu giảm',
                'discount_amount' => 'Giá trị giảm',
                'min_order_amount' => 'Đơn hàng tối thiểu',
                'max_usage' => 'Số lần sử dụng tối đa',
                'start_at' => 'Thời gian bắt đầu',
                'end_at' => 'Thời gian kết thúc',
            ],
            array_slice($columns, 2)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        // $columns['stock_status'] = 'stock_status';
        // $columns['categories'] = 'categories';
        // $columns['lang'] = 'lang';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa mã giảm giá',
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

    public static function manage_custom_column($column, $coupon_id, $coupon) {
        switch ($column) {
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $coupon_id . '">';
                break;

            case 'title':
                $editUrl = admin_url(TAXONOMY, 'edit', $coupon->id);
                // Link tiêu đề
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo e($coupon->title);
                echo '</a>';
                break;   

            case 'code':
                echo $coupon->code ?? "";
                break;
            
            case 'discount_type':
                echo $coupon->discount_type == 'fixed' ? 'Cố định' : 'Phần trăm';
                break;
            
            case 'discount_amount':
                if($coupon->discount_type == 'fixed') {
                    echo number_format($coupon->discount_amount, 0, ',', '.') . '₫';
                } elseif($coupon->discount_type == 'percent') {
                    echo $coupon->discount_amount . '%';
                }
                break;

            case 'min_order_amount':
                echo number_format($coupon->min_order_amount, 0, ',', '.') . '₫';
                break;

            case 'max_usage':
                echo $coupon->max_usage;
                break;

            case 'start_at':
                echo $coupon->start_at ? \Carbon\Carbon::parse($coupon->start_at)->format('d/m/Y') : '';
                break;
            
            case 'end_at':
                echo $coupon->end_at ? \Carbon\Carbon::parse($coupon->end_at)->format('d/m/Y') : '';
                break;

            case 'date':
                echo $coupon->created_at->format('d/m/Y H:i');
                break;

            case 'action':
                echo '<div class="row_action">';

                // Nút "Chỉnh sửa"
                echo '<a class="btn-action action-edit" href="' . admin_url(TAXONOMY, 'edit', $coupon->id) . '" tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                echo '<a class="btn-action action-delete" href="' . admin_url(TAXONOMY, 'delete', $coupon->id) . '" tooltip="Xóa bỏ"
                        onclick="event.preventDefault(); 
                            if(confirm(\'Bạn sắp Xóa sản phẩm này vĩnh viễn?\\nHành động này không thể hoàn tác\')) {
                                document.getElementById(\'delete-form-' . $coupon->id . '\').submit();
                            }">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                echo '</a>';

                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        // $column = 'author';
        return $column;
    }

    public static function post_index_row_actions($actions, $coupon_id, $coupon)
    {
        $editUrl = admin_url(TAXONOMY, 'edit', $coupon->id);
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault(); 
                                    if (do_delete(' . $coupon->id . ')) {
                                        document.getElementById(\'delete-form-' . $coupon->id . '\').submit();
                                    }">Xóa</a></li>';
        
        return $actions;
    }
}