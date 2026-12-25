<?php
namespace BmContent\Plugins\Woocommerce\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
    
use BmContent\Plugins\Woocommerce\Models\ProductModel;
    
class ProductAttributesTableHook {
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
                'title' => 'Tên',
                'label' => 'Nhãn',
                'slug' => 'Đường dẫn',
                'value' => 'Giá trị',
            ],
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['title'] = 'title';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa thuộc tính',
        ]);
        return $actions;
    }

    public static function manage_custom_column($column, $attribute_id, $attribute)
    {
        switch ($column) {
            // 🟢 Cột Checkbox
            case 'checkbox':
                if ($attribute_id != get_option('category_default')) {
                    echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $attribute_id . '">';
                }
                break;

            // 🟢 Cột Tiêu đề + Hành động
            case 'title':
                $editUrl = admin_url('product/attributes', 'edit', $attribute_id);

                // Tiêu đề
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo e($attribute->title);
                echo '</a>';
                break;
           
            // 🟢 Cột Tiêu đề + Hành động
            case 'label':
                echo e($attribute->label);
                break;

            // 🟢 Cột Slug
            case 'slug':
                echo e($attribute->slug);
                break;

            // 🟢 Cột Giá trị
            case 'value':
                echo '<p>'. $attribute->values->pluck('value')->join(', ') .'</p>';
                echo '<a href="' . admin_url('product/attributes', 'value', $attribute->id) . '" class="configure-terms">Cấu hình chủng loại của thuộc tính sản phẩm</a>';
                break;
        }
    }

    public static function post_index_row_actions($actions, $attribute_id, $attribute)
    {
        // URL chỉnh sửa
        $editUrl = admin_url('product/attributes', 'edit', $attribute_id);
        $quickEditUrl = admin_url('product/attributes', 'action', ['do' => 'editjs', 'id' => $attribute_id]);

        // Bắt đầu thêm các hành động
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        // $actions['quick_edit'] = '<li><a class="row-action row-action-editjs" href="' . $quickEditUrl . '">Sửa nhanh</a></li>';

        $deleteUrl = admin_url('product/attributes', 'delete', $attribute_id);
        $actions['delete'] = '<li>
            <a class="row-action row-action-delete" href="' . $deleteUrl . '" 
                onclick="event.preventDefault(); 
                if(confirm(\'Bạn sắp Xóa chuyên mục này vĩnh viễn? \nHành động này không thể hoàn tác\')) {
                    document.getElementById(\'delete-form-' . $attribute_id . '\').submit();
                }">
                Xóa vĩnh viễn
            </a>
        </li>';
        
        return $actions;
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'title';
        return $column;
    }
}