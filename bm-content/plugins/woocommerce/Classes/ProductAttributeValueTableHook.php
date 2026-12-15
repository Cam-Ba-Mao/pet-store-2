<?php
namespace BmContent\Plugins\Woocommerce\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class ProductAttributeValueTableHook {
    
    public static function init() {
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 4);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 4);
    }

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 1),
            [
                'value' => 'Giá trị',
                'sort_order' => 'Thứ tự',
            ],
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['value'] = 'value';
        $columns['sort_order'] = 'sort_order';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa thuộc tính',
        ]);
        return $actions;
    }

    public static function manage_custom_column($column, $value_id, $value, $options=[])
    {
        switch ($column) {
            // 🟢 Cột Checkbox
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $value_id . '">';
                break;

            // 🟢 Cột Tiêu đề + Hành động
            case 'value':
                $editUrl = admin_url('product/attributes/value', 'edit', ['attributeId' => $options['attribute']->id, 'valueId' => $value->id]);

                // Tiêu đề
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo e($value->value);
                echo '</a>';
                break;

            // 🟢 Cột Slug
            case 'sort_order':
                echo e($value->sort_order);
                break;
        }
    }

    public static function post_index_row_actions($actions, $value_id, $value, $options=[])
    {
        // URL chỉnh sửa
        $editUrl = admin_url('product/attributes/value', 'edit', ['attributeId' => $options['attribute']->id, 'valueId' => $value->id]);

        // Bắt đầu thêm các hành động
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['delete'] = '<li>
            <a class="row-action row-action-delete" href="#" 
                onclick="event.preventDefault(); 
                if(confirm(\'Bạn sắp Xóa chuyên mục này vĩnh viễn? \nHành động này không thể hoàn tác\')) {
                    document.getElementById(\'delete-form-' . $value_id . '\').submit();
                }">
                Xóa vĩnh viễn
            </a>
        </li>';
        
        return $actions;
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'value';
        return $column;
    }
}