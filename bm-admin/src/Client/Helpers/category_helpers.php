<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

use BmAdmin\Modules\Post\Models\PostCategoryModel;

if (!function_exists('get_categories')) {
    function get_categories($withPosts = false, $lang = null)
    {
        $lang = $lang ?? frontend_locale();
        
        $query = PostCategoryModel::query()->select('bm_post_categories.*');
        $query = apply_filters('category_filter_by_lang', $query, $lang);

        // 🟢 Sửa .name thành .title
        $query->orderBy('bm_post_categories.title');
            
        if ($withPosts) {
            $query->with(['posts' => function ($q) use ($lang) {
                $q = apply_filters('posts_filter_by_lang', $q, ['lang' => $lang]);
                $q->where('lang', $lang)->where('status', 'publish');
            }]);
        }

        return $query->get()->map(function ($category) use ($lang) {
            $category->url = get_category_link($category, $lang);
            return $category;
        });
    }
}

if (!function_exists('get_category')) {
    /**
     * Lấy thông tin chi tiết một chuyên mục dựa trên ID hoặc Slug
     *
     * @param int|string $id_or_slug
     * @param string|null $lang
     * @return PostCategoryModel|null
     */
    function get_category($id_or_slug, $lang = null)
    {
        $query = PostCategoryModel::query();

        if (is_numeric($id_or_slug)) {
            $query->where('id', $id_or_slug);
        } else {
            $query->where('slug', $id_or_slug);
        }

        $category = $query->first();

        if ($category) {
            $category->url = get_category_link($category, $lang);
        }

        return $category;
    }
}

if (!function_exists('get_category_link')) {
    /**
     * Lấy đường dẫn URL của chuyên mục (Nhận $lang trực tiếp từ tham số)
     *
     * @param int|string|object $category ID, Slug hoặc Instance của Category
     * @param string|null $lang Ngôn ngữ muốn build link (nếu null sẽ lấy frontend_locale)
     * @return string
     */
    function get_category_link($category, $lang = null)
    {
        if (empty($category)) {
            return url('/');
        }

        // Xác định ngôn ngữ cần build: Ưu tiên tham số truyền vào, không có thì lấy locale hiện tại
        $useLang = $lang ?? frontend_locale();

        // Nếu truyền vào ID hoặc Slug thay vì Object
        if (!is_object($category)) {
            $category = get_category($category, $useLang);
            if (!$category) return url('/');
        }

        // 1. Xử lý Cấu trúc Base URL (category_base)
        $base = trim(get_option('category_base') ?: 'category', '/');
        $innerPath = ($base ? $base . '/' : '') . $category->slug;

        // 2. FILTER 1: Sửa path thô trước khi gắn ngôn ngữ (Cho plugin xóa category base)
        $innerPath = apply_filters('get_category_link_path', $innerPath, $category, $useLang);

        // 3. ĐÓNG GÓI VỚI PREFIX NGÔN NGỮ (Dùng biến $useLang vừa xác định)
        $finalPath = bm_apply_lang_prefix($innerPath, $useLang);
        // Xây dựng URL cuối cùng, đảm bảo có dấu / ở cuối nếu không phải trang chủ gốc
        $url = empty($finalPath) ? url('/') : url('/' . ltrim($finalPath, '/'));

        // 4. FILTER 2: Lọc lại URL full cuối cùng
        $url = apply_filters('category_link', $url, $category, $useLang);

        // Đảm bảo bọc lại dấu / cuối cùng phòng trường hợp filter ngoài làm mất
        return $url === url('/') ? $url : rtrim($url, '/') . '/';
    }
}

if (!function_exists('get_current_category')) {
    /**
     * Lấy Model danh mục bài viết hiện tại
     */
    function get_current_category() {
        // Chỉ xử lý nếu đang ở trang category bài viết
        if (!is_category()) {
            return null;
        }

        $object = get_queried_object();

        // Kiểm tra đúng là instance của PostCategoryModel
        if ($object instanceof \BmAdmin\Modules\Post\Models\PostCategoryModel) {
            return $object;
        }

        return null;
    }
}