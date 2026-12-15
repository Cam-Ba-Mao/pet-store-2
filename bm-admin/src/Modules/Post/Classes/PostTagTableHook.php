<?php
namespace BmAdmin\Modules\Post\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Post\Models\PostModel;

class PostTagTableHook {
    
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
            'delete' => __('post::tag.Xóa thẻ'),
        ]);
        return $actions;
    }

    public static function manage_custom_column($column, $tag_id, $tag)
    {
        switch ($column) {
            // 🟢 Cột Checkbox
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $tag_id . '">';
                break;

            // 🟢 Cột Tiêu đề + Hành động
            case 'title':
                $editUrl = admin_url(TAXONOMY, 'edit', $tag_id);
                $quickEditUrl = admin_url(TAXONOMY, 'action', ['do' => 'editjs', 'id' => $tag_id]);

                // Tiêu đề
                echo '<a class="title-link-edit" href="' . $editUrl . '">';
                echo str_repeat('— ', (int) $tag->level);
                echo e($tag->title);
                echo '</a>';
                break;

            // 🟢 Cột Slug
            case 'slug':
                echo e($tag->slug);
                break;

            // 🟢 Cột Mô tả
            case 'description':
                echo $tag->description ? e($tag->description) : '-';
                break;

            // 🟢 Cột Đếm bài viết
            case 'count':
                $countUrl = admin_url('post', 'index', ['tag_id' => $tag_id]);
                echo '<a href="' . $countUrl . '">' . (int) $tag->posts_count . '</a>';
                break;                
        }
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'title';
        return $column;
    }

    public static function post_index_row_actions($actions, $tag_id, $tag)
    {
        // URL chỉnh sửa
        $editUrl = admin_url(TAXONOMY, 'edit', $tag_id);
        $quickEditUrl = admin_url(TAXONOMY, 'action', ['do' => 'editjs', 'id' => $tag_id]);
        $deleteUrl = admin_url(TAXONOMY, 'delete', $tag_id);

        // Bắt đầu thêm các hành động
        $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
        $actions['quick_edit'] = '<li><a class="row-action row-action-editjs" href="' . $quickEditUrl . '">Sửa nhanh</a></li>';
        $actions['delete'] = '<li>
            <a class="row-action row-action-delete" href="' . $deleteUrl . '" 
                onclick="event.preventDefault(); 
                if(confirm(\'Bạn sắp Xóa thẻ này vĩnh viễn? \nHành động này không thể hoàn tác\')) {
                    document.getElementById(\'delete-form-' . $tag_id . '\').submit();
                }">
                Xóa vĩnh viễn
            </a>
        </li>';

        // Xem thẻ (preview) - Sử dụng hàm get_tag_link của Core
        $tagSlug = get_tag_link($tag);

        // Giữ lại filter tổng cho chuyên mục để các plugin khác can thiệp khi cần
        $tagSlug = apply_filters(TAXONOMY . '_preview_url', $tagSlug, $tag);

        // Phòng thủ nếu có filter nào can thiệp trả về slug thô chưa có domain
        if (!str_starts_with($tagSlug, 'http')) {
            $tagSlug = url($tagSlug);
        }

        $actions['view'] = '<li><a class="preview-link" href="' . $tagSlug . '" target="_blank">Xem</a></li>';
        return $actions;
    }
}