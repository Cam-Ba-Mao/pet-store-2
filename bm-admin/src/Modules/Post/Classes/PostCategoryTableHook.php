<?php
namespace BmAdmin\Modules\Post\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Post\Models\PostModel;

class PostCategoryTableHook {
    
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
            array_slice($columns, 0, 2),
            [
                'slug' => __('admin::global.Đường dẫn'),
                'description' => __('admin::global.Mô tả'),
                'count' => __('admin::global.Lượt'),
            ],
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['count'] = 'count';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions = array_merge($actions, [
            'delete' => __('post::category.Xóa chuyên mục'),
        ]);
        return $actions;
    }

    public static function manage_custom_column($column, $category_id, $category)
    {
        switch ($column) {
            // 🟢 Cột Checkbox
            case 'checkbox':
                if ($category_id != get_option('category_default')) {
                    echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $category_id . '">';
                }
                break;

            // 🟢 Cột Tiêu đề + Hành động
            case 'title':
                // Tiêu đề
                $editUrl = admin_url(TAXONOMY, 'edit', $category_id);
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo str_repeat('— ', (int) $category->level);
                echo e($category->title);
                echo '</a>';
                break;

            // 🟢 Cột Slug
            case 'slug':
                echo e($category->slug);
                break;

            // 🟢 Cột Mô tả
            case 'description':
                if (!empty($category->description)) {
                    // 1. Loại bỏ toàn bộ thẻ HTML để lấy văn bản thuần
                    $plainText = strip_tags($category->description);
                    
                    // 2. Escape chuỗi để an toàn khi đưa vào thuộc tính HTML (ví dụ dùng cho attribute title)
                    $fullDescription = e($plainText);
                    
                    // 3. Cắt ký tự an toàn với tiếng Việt/tiếng Nhật (Multi-byte)
                    $shortDescription = \Illuminate\Support\Str::limit($fullDescription, 100, '...');
                    // $shortDescription = mb_strimwidth($fullDescription, 0, 60, '...');

                    // Hiển thị ra ngoài, rê chuột vào vẫn xem được full text thuần
                    echo '<span title="' . $fullDescription . '">' . $shortDescription . '</span>';
                } else {
                    echo '-';
                }
                break;

            // 🟢 Cột Đếm Chuyên mục
            case 'count':
                $countUrl = admin_url('post', 'index', ['cat_id' => $category_id]);
                echo '<a href="' . $countUrl . '">' . (int) $category->posts_count . '</a>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'title';
        return $column;
    }

    public static function post_index_row_actions($actions, $category_id, $category)
    {
        // URL chỉnh sửa
        $editUrl = admin_url(TAXONOMY, 'edit', $category_id);
        $quickEditUrl = admin_url(TAXONOMY, 'action', ['do' => 'editjs', 'id' => $category_id]);

        // Bắt đầu thêm các hành động
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">'. __('admin::global.Chỉnh sửa') .'</a></li>';
        $actions['quick_edit'] = '<li><a class="row-action row-action-editjs" href="' . $quickEditUrl . '">'. __('admin::global.Chỉnh nhanh') .'</a></li>';

        // Xóa chuyên mục (trừ khi là chuyên mục mặc định)
        if ($category_id != get_option('category_default')) {
            $deleteUrl = admin_url(TAXONOMY, 'delete', $category_id);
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
        
        // Xem chuyên mục (preview) - Sử dụng hàm get_category_link của Core
        $catSlug = get_category_link($category);

        // Giữ lại filter tổng cho chuyên mục để các plugin khác can thiệp khi cần
        $catSlug = apply_filters(TAXONOMY . '_preview_url', $catSlug, $category);

        // Phòng thủ nếu có filter nào can thiệp trả về slug thô chưa có domain
        if (!str_starts_with($catSlug, 'http')) {
            $catSlug = url($catSlug);
        }

        $actions['view'] = '<li><a class="preview-link" href="' . $catSlug . '" target="_blank">'. __('admin::global.Xem') .'</a></li>';

        return $actions;
    }
}