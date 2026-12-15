<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

use BmAdmin\Modules\Page\Models\PageModel;

/**
 * Lấy ID của page theo template
 */
if (!function_exists('get_page_id_by_template')) {
    function get_page_id_by_template($template, $lang = null)
    {
        $page = get_page_by_template($template, $lang);
        return $page ? $page->id : null;
    }
}

/**
 * Lấy thông tin page theo template
 */
if (!function_exists('get_page_by_template')) {
    function get_page_by_template($template, $lang = null)
    {
        $lang = $lang ?: frontend_locale();

        // 1️⃣ Lấy tất cả page có template này
        $pageID = PageModel::where('template', $template)->pluck('id');
        if ($pageID->isEmpty()) {
            return null;
        }

        // ❌ Nếu không có Polylang → lấy page đầu tiên
        if (!function_exists('get_translation')) {
            return PageModel::find($pageID->first());
        }

        // 2️⃣ Có Polylang → xử lý đa ngôn ngữ Tìm trong bảng bm_translations bản có lang tương ứng
        $trans = get_translation($pageID, 'page', $lang);

        // 3️⃣ Nếu tìm thấy → trả về page tương ứng
        if ($trans) {
            return PageModel::find($trans->object_id);
        }

        // 4️⃣ Nếu không có bản đúng ngôn ngữ → lấy bản mặc định (is_default = 1)
        $default = DB::table('bm_translations')
            ->where('object_type', 'page')
            ->whereIn('object_id', $pageID)
            ->where('is_default', 1)
            ->first();

        return $default ? PageModel::find($default->object_id) : null;
    }
}

/**
 * Kiểm tra page hiện tại có sử dụng template nhất định không
 */
function is_page_template($template)
{
    $currentPage = get_current_page();
    return $currentPage && $currentPage->template === $template;
}

/**
 * Hàm giả lập lấy thông tin page hiện tại nếu cần (ví dụ trong middleware, controller,...)
 */
function get_current_page()
{
    // Nếu là trang chủ, trả về page có template là home
    if (request()->is('/')) {
        if (get_option('show_on_front') === 'page') {
            $pageId = get_option('page_on_front');
            $page = PageModel::find($pageId);

            if ($page) {
                return $page;
            }
        }
    }

    // Nếu không, lấy slug từ URL
    $slug = request()->segment(1);
    if (!$slug) return null;

    return PageModel::where('slug', $slug)->first();
}

if (!function_exists('is_current_page')) {
    function is_current_page($id = null)
    {
        $lang = frontend_locale();
        $segments = request()->segments();

        // Nếu URL có prefix ngôn ngữ thì bỏ
        if (!empty($segments[0]) && in_array($segments[0], ['vi', 'en', 'ja'])) {
            array_shift($segments);
        }

        $slug = $segments[0] ?? '';
        if (!$slug) return false;

        // Lấy page hiện tại theo slug
        $currentPage = PageModel::where('slug', $slug)->first();
        if (!$currentPage) return false;

        // Nếu không truyền ID → chỉ cần xác định page này tồn tại
        if (!$id) return true;

        // Lấy bản dịch để so sánh translation_group
        $transCurrent = DB::table('bm_translations')
            ->where('object_type', 'page')
            ->where('object_id', $currentPage->id)
            ->first();

        $transTarget = DB::table('bm_translations')
            ->where('object_type', 'page')
            ->where('object_id', $id)
            ->first();

        if (!$transCurrent || !$transTarget) return false;

        return $transCurrent->translation_group == $transTarget->translation_group;
    }
}

if (!function_exists('get_page')) {
    /**
     * Lấy dữ liệu của một trang tĩnh (Page) cụ thể.
     */
    function get_page($page = null)
    {
        if (is_null($page)) {
            if (config('is_page') && config('current_page_id')) {
                if (config()->has('current_page_object')) {
                    return config('current_page_object');
                }
                $page = config('current_page_id');
            } else {
                return null;
            }
        }

        if ($page instanceof PageModel) {
            if (empty($page->url)) {
                $page->url = get_page_link($page);
            }
            return $page;
        }

        $pageResult = null;
        if (is_numeric($page)) {
            $pageResult = PageModel::find($page);
        } elseif (is_string($page)) {
            $pageResult = PageModel::where('slug', $page)->first();
        }

        if ($pageResult) {
            $pageResult->url = get_page_link($pageResult);
            return $pageResult;
        }

        return null;
    }
}

if (!function_exists('get_page_link')) {
    function get_page_link($id)
    {
        return get_permalink($id, 'page');
    }
}