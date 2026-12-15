<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\User\Models\BmUserMeta;
use BmAdmin\Modules\Post\Models\PostMetaModel;
use BmAdmin\Modules\Page\Models\PageMetaModel;

if (!function_exists('get_user_meta')) {
    /**
     * Lấy giá trị metadata của user theo key (giống WordPress) với Static Runtime Cache.
     *
     * @param  int         $user_id
     * @param  string|null $key
     * @param  bool        $single
     * @return mixed
     */
    function get_user_meta($user_id, $key = null, $single = true)
    {
        if (!$user_id) return null;

        // 1. Kiểm tra nếu là User hiện tại (đã được BmAuth::user() cache trên RAM)
        $currentUser = \BmAdmin\Core\Services\BmAuth::user();
        if ($currentUser && $currentUser->id == $user_id) {
            if ($key === null) {
                return $currentUser->getAllMeta();
            }
            return $currentUser->getMeta($key);
        }

        // 2. Sử dụng Static Cache trong RAM cho các User khác để tránh query trùng trong 1 Request
        static $userMetasCache = [];

        if (!isset($userMetasCache[$user_id])) {
            $userMetasCache[$user_id] = \BmAdmin\Modules\User\Models\BmUserMeta::where('user_id', $user_id)->get();
        }

        $userMetas = $userMetasCache[$user_id];

        // Trả về toàn bộ key => value
        if ($key === null) {
            return $userMetas->pluck('meta_value', 'meta_key')->toArray();
        }

        // Trả về 1 giá trị duy nhất (single)
        if ($single) {
            $record = $userMetas->firstWhere('meta_key', $key);
            return $record ? $record->meta_value : null;
        }

        // Trả về mảng danh sách nếu $single = false
        return $userMetas->where('meta_key', $key)->pluck('meta_value')->toArray();
    }
}

if (!function_exists('update_user_meta')) {
    function update_user_meta($user_id, $key, $value)
    {
        if (!$user_id || !$key) return false;

        return BmUserMeta::updateOrCreate(
            ['user_id' => $user_id, 'meta_key' => $key],
            ['meta_value' => $value]
        );
    }
}

if (!function_exists('get_post_meta')) {
    /**
     * Lấy giá trị metadata của post theo key (giống WordPress).
     *
     * @param  int         $post_id
     * @param  string|null $key
     * @param  bool        $single
     * @return mixed
     */
    function get_post_meta($post_id, $key = null, $single = true)
    {
        if (!$post_id) return null;

        if ($key === null) {
            // Lấy toàn bộ meta dạng key => value
            return PostMetaModel::where('post_id', $post_id)->pluck('meta_value', 'meta_key')->toArray();
        }

        $query = PostMetaModel::where('post_id', $post_id)->where('meta_key', $key);

        if ($single) {
            $record = $query->first();
            return $record ? $record->meta_value : null;
        }

        // Trả về tất cả các bản ghi cùng key nếu có nhiều
        return $query->pluck('meta_value')->toArray();
    }
}

if (!function_exists('update_post_meta')) {
    function update_post_meta($post_id, $key, $value)
    {
        if (!$post_id || !$key) return false;

        return PostMetaModel::updateOrCreate(
            ['post_id' => $post_id, 'meta_key' => $key],
            ['meta_value' => $value]
        );
    }
}

if (!function_exists('delete_post_meta')) {
    function delete_post_meta($post_id, $key)
    {
        if (!$post_id || !$key) return false;

        return PostMetaModel::where('post_id', $post_id)->where('meta_key', $key)->delete();
    }
}

if (!function_exists('get_page_meta')) {
    function get_page_meta($page_id, $key = null, $single = true)
    {
        if (!$page_id) return null;

        if ($key === null) {
            return PageMetaModel::where('page_id', $page_id)->pluck('meta_value', 'meta_key')->toArray();
        }

        $query = PageMetaModel::where('page_id', $page_id)->where('meta_key', $key);

        if ($single) {
            $record = $query->first();
            return $record ? $record->meta_value : null;
        }

        return $query->pluck('meta_value')->toArray();
    }
}

if (!function_exists('update_page_meta')) {
    function update_page_meta($page_id, $key, $value)
    {
        if (!$page_id || !$key) return false;

        return PageMetaModel::updateOrCreate(
            ['page_id' => $page_id, 'meta_key' => $key],
            ['meta_value' => $value]
        );
    }
}

if (!function_exists('delete_page_meta')) {
    function delete_page_meta($page_id, $key)
    {
        if (!$page_id || !$key) return false;

        return PageMetaModel::where('page_id', $page_id)->where('meta_key', $key)->delete();
    }
}