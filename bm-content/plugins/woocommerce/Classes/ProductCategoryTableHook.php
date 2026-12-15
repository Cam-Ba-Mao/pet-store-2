<?php
namespace BmContent\Plugins\Woocommerce\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
    
use BmContent\Plugins\Woocommerce\Models\ProducModel;

class ProductCategoryTableHook {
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
                'thumbnail' => 'Hình ảnh',
                'slug' => 'Đường dẫn',
                'description' => 'Mô tả',
                'count' => 'Lượt',
            ],
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['name'] = 'name';
        $columns['count'] = 'count';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => 'Xóa chuyên mục',
        ]);
        return $actions;
    }

    public static function manage_custom_column($column, $category_id, $category)
    {
        switch ($column) {
            // 🟢 Cột Checkbox
            case 'checkbox':
                if ($category_id != get_option('product_category_default')) {
                    echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $category_id . '">';
                }
                break;

            // 🟢 Cột Tiêu đề + Hành động
            case 'name':
                $editUrl = admin_url('product/category', 'edit', $category_id);
                $quickEditUrl = admin_url('product/category', 'action', ['do' => 'editjs', 'id' => $category_id]);

                // Tiêu đề
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo str_repeat('— ', (int) $category->level);
                echo e($category->title);
                echo '</a>';
                break;

            // 🟢 Cột Slug
            case 'thumbnail':
                echo '<img src="'.($category->thumbnail ? upload_url($category->thumbnail) : upload_url('no-thumbnail.png')).'" width="50" alt="">';
                break;

            // 🟢 Cột Slug
            case 'slug':
                echo e($category->slug);
                break;

            // 🟢 Cột Mô tả
            case 'description':
                echo $category->description ? e($category->description) : '-';
                break;

            // 🟢 Cột Đếm Chuyên mục
            case 'count':
                $countUrl = admin_url('product', 'index', ['cat_id' => $category_id]);
                echo '<a href="' . $countUrl . '">' . (int) $category->products_count . '</a>';
                break;
        }
    }

    public static function post_index_row_actions($actions, $category_id, $category)
    {
        // URL chỉnh sửa
        $editUrl = admin_url('product/category', 'edit', $category_id);
        $quickEditUrl = admin_url('product/category', 'action', ['do' => 'editjs', 'id' => $category_id]);

        // Bắt đầu thêm các hành động
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['quick_edit'] = '<li><a class="row-action row-action-editjs" href="' . $quickEditUrl . '">Sửa nhanh</a></li>';

        // Xóa chuyên mục (trừ khi là chuyên mục mặc định)
        if ($category_id != get_option('product_category_default')) {
            $deleteUrl = admin_url('product/category', 'delete', $category_id);
            $actions['delete'] = '<li>
                <a class="row-action row-action-delete" href="' . $deleteUrl . '" 
                    onclick="event.preventDefault(); 
                    if(confirm(\'Bạn sắp Xóa chuyên mục này vĩnh viễn? \nHành động này không thể hoàn tác\')) {
                        document.getElementById(\'delete-form-' . $category_id . '\').submit();
                    }">
                    Xóa vĩnh viễn
                </a>
            </li>';
        }
        
        // Xem chuyên mục (preview)
        $catBase = get_option('product_category_base') ?: 'product-category';
        $baseSlug = $catBase ? $catBase . '/' . $category->slug : $category->slug;
        $catSlug = apply_filters('product/category' . '_preview_url', $baseSlug, $category);

        // Chuyển thành URL đầy đủ nếu filter chưa trả về URL
        if (!str_starts_with($catSlug, 'http')) {
            $catSlug = url($catSlug);
        }

        $actions['view'] = '<li><a class="preview-link" href="' . $catSlug . '" target="_blank">Xem</a></li>';

        return $actions;
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'name';
        return $column;
    }
}