<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

if (!function_exists('get_tag')) {
    /**
     * Lấy thông tin chi tiết một thẻ tag dựa trên ID hoặc Slug
     *
     * @param int|string $id_or_slug
     * @param string|null $lang
     * @return TagModel|null
     */
    function get_tag($id_or_slug, $lang = null)
    {
        $query = \BmAdmin\Modules\Post\Models\TagModel::query();

        if (is_numeric($id_or_slug)) {
            $query->where('id', $id_or_slug);
        } else {
            $query->where('slug', $id_or_slug);
        }

        $tag = $query->first();

        if ($tag) {
            $tag->url = get_tag_link($tag, $lang);
        }

        return $tag;
    }
}

if (!function_exists('get_tag_link')) {
    /**
     * Lấy đường dẫn URL của thẻ tag (Nhận $lang trực tiếp từ tham số)
     *
     * @param int|string|object $tag ID, Slug hoặc Instance của TagModel
     * @param string|null $lang Ngôn ngữ muốn build link (nếu null sẽ lấy frontend_locale)
     * @return string
     */
    function get_tag_link($tag, $lang = null)
    {
        if (empty($tag)) {
            return url('/');
        }

        // Xác định ngôn ngữ cần build: Ưu tiên tham số truyền vào, không có thì lấy locale hiện tại
        $useLang = $lang ?? frontend_locale();

        // Nếu truyền vào ID hoặc Slug thay vì Object
        if (!is_object($tag)) {
            $tag = get_tag($tag, $useLang);
            if (!$tag) return url('/');
        }

        // 1. Xử lý Cấu trúc Base URL (tag_base) - Mặc định là 'tag' nếu admin chưa cấu hình
        $base = trim(get_option('tag_base') ?: 'tag', '/');
        $innerPath = ($base ? $base . '/' : '') . $tag->slug;

        // 2. FILTER 1: Sửa path thô trước khi gắn ngôn ngữ (Cho plugin xóa tag base hoặc sửa cấu trúc)
        if (function_exists('apply_filters')) {
            $innerPath = apply_filters('get_tag_link_path', $innerPath, $tag, $useLang);
        }

        // 3. ĐÓNG GÓI VỚI PREFIX NGÔN NGỮ (Dùng biến $useLang vừa xác định)
        $finalPath = bm_apply_lang_prefix($innerPath, $useLang);
        
        // Xây dựng URL cuối cùng, đảm bảo có dấu / ở cuối nếu không phải trang chủ gốc
        $url = empty($finalPath) ? url('/') : url('/' . ltrim($finalPath, '/'));

        // 4. FILTER 2: Lọc lại URL full cuối cùng cho Tag
        if (function_exists('apply_filters')) {
            $url = apply_filters('tag_link', $url, $tag, $useLang);
        }

        // Đảm bảo bọc lại dấu / cuối cùng phòng trường hợp filter ngoài làm mất (giúp chuẩn hóa chuẩn SEO)
        return $url === url('/') ? $url : rtrim($url, '/') . '/';
    }
}

if (!function_exists('get_post_tags')) {
    /**
     * Lấy tất cả thẻ (tags) của bài viết
     *
     * @param int $post_id
     * @param string|null $lang
     * @return \Illuminate\Support\Collection
     */
    function get_post_tags($post_id, $lang = null)
    {
        $useLang = $lang ?? frontend_locale();

        $post = \BmAdmin\Modules\Post\Models\PostModel::with('tags')->find($post_id);

        if (!$post || $post->tags->isEmpty()) {
            return collect();
        }

        return $post->tags->map(function ($tag) use ($useLang) {
            $tag->url = get_tag_link($tag, $useLang);
            return $tag;
        });
    }
}