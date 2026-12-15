<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

if (!function_exists('bm_apply_lang_prefix')) {
    /**
     * Helper dùng chung để thêm prefix ngôn ngữ vào path dựa trên cấu hình Polylang
     * Đã được cấu hình để luôn đảm bảo có dấu / ở cuối link
     */
    function bm_apply_lang_prefix($path, $lang)
    {
        $p = trim($path, '/'); // Bóc sạch dấu / thừa ở cả 2 đầu trước khi xử lý

        // 🔹 BƯỚC KIỂM TRA QUAN TRỌNG:
        // Nếu Plugin Polylang KHÔNG hoạt động (không tìm thấy hàm core của plugin)
        // Thì trả về path nguyên bản, không cộng prefix ngôn ngữ nào cả.
        if (!function_exists('pll_get_languages_data')) {
            if (empty($p)) return '';
            return $p . '/';
        }

        // --- Xử lý khi Plugin Polylang ĐANG BẬT ---
        $pllData = pll_get_languages_data();
        $defaultCodes = $pllData['defaults_map'] ?? ['vi'];
        $hideDefaultLang = get_option('hide_default_lang') == 1;

        if (in_array($lang, $defaultCodes)) {
            if ($hideDefaultLang) {
                // Nếu là trang chủ mặc định ẩn code (ví dụ: chuỗi rỗng) -> Trả về rỗng để url('/') không bị double slash
                if (empty($p)) return '';
                return $p . '/';
            } else {
                $first = explode('/', $p)[0] ?? '';
                if ($first === $lang) {
                    return $p . '/';
                }
                return empty($p) ? $lang . '/' : $lang . '/' . $p . '/';
            }
        }
        
        if (empty($p)) {
            return $lang . '/';
        }
        
        $first = explode('/', $p)[0] ?? '';
        if ($first === $lang) {
            return $p . '/';
        }
        
        return $lang . '/' . $p . '/';
    }
}

if (!function_exists('paginate')) {
    /**
     * Phân trang cho Eloquent Query Builder trong môi trường hybrid WordPress/Laravel
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $perPage Số lượng item trên một trang
     * @param string|null $basePath Đường dẫn cơ sở để phân trang
     * @param int|null $currentPage Trang hiện tại (Mặc định tự nhận diện từ request)
     * @return LengthAwarePaginator
     */
    function paginate($query, $perPage = 10, $basePath = null, $currentPage = null)
    {
        // 1. Tự động lấy trang hiện tại từ Request nếu không truyền vào
        $currentPage = $currentPage ?: (int) request()->get('page', 1);
        if ($currentPage < 1) {
            $currentPage = 1;
        }

        // 2. Clone query để tránh làm thay đổi $query gốc phía ngoài
        $countQuery = clone $query;
        $total = $countQuery->count();

        // 3. Tính Offset và lấy kết quả
        $offset = ($currentPage - 1) * $perPage;
        $results = (clone $query)->skip($offset)->take($perPage)->get();

        // 4. Xác định path (nếu không truyền thì lấy URL hiện tại không kèm query string)
        $path = $basePath ?: request()->url();

        // 5. Khởi tạo LengthAwarePaginator
        $paginator = new LengthAwarePaginator(
            $results, 
            $total, 
            $perPage, 
            $currentPage, 
            [
                'path'     => $path,
                'pageName' => 'page',
            ]
        );

        // 6. Tự động giữ lại toàn bộ tham số GET hiện tại trên URL (ví dụ: ?s=search_key&filter=new)
        return $paginator->appends(request()->query());
    }
}

if (!function_exists('bm_get_current_user')) {
    function bm_get_current_user() {
        $user = \BmAdmin\Modules\User\Models\BmUser::find(session('user_id'));
        return $user;
    }
}

if (!function_exists('is_front_page')) {
    function is_front_page()
    {   
        return config(__function__) ?? false;
    }
}

if (!function_exists('is_page')) {
    function is_page()
    {   
        return config('is_page', false);
    }
}

if (!function_exists('is_category')) {
    function is_category()
    {   
        return config('is_category', false);
    }
}

if (!function_exists('is_tag')) {
    function is_tag()
    {   
        return config('is_tag', false);
    }
}

if (!function_exists('is_single')) {
    function is_single() {
        return config('is_single', false);
    }
}

if (!function_exists('is_singular')) {
    function is_singular($type = null) {
        if ($type) {
            return (bool) config('is_singular_' . $type, false);
        }
        return config('is_single', false)
            || config('is_page', false)
            || config('is_singular_post', false)
            || config('is_singular_product', false);
    }
}

if (!function_exists('is_page_template')) {
    function is_page_template($template = '')
    {
        $current = ltrim(str_replace('.php', '', (string) config('current_page_template', '')), '/');
        if ($template === '') {
            return $current !== '' && $current !== 'default';
        }
        $target = ltrim(str_replace('.php', '', (string) $template), '/');
        return $current === $target;
    }
}

if (!function_exists('is_search')) {
    function is_search()
    {   
        return config(__function__) ?? false;
    }
}

if (!function_exists('get_permalink')) {
    /**
     * Lấy đường dẫn URL của bài viết/trang tĩnh (Động theo permalink_structure)
     */
    function get_permalink($id, $post_type = 'post', $lang = null)
    {
        if (empty($id)) {
            return '';
        }

        // Lấy cấu hình permalink_structure để làm chuẩn
        $structure = get_option('permalink_structure', '/%postname%/');
        $shouldHaveTrailingSlash = str_ends_with(rtrim($structure, ' '), '/');

        // Nếu đã là full URL và có chứa tham số query ? hoặc hashtag # thì giữ nguyên
        if (is_string($id) && strpos($id, '://') !== false) {
            if (str_contains($id, '?') || str_contains($id, '#')) {
                return $id;
            }
            // Chuẩn hóa dựa trên cấu hình permalink_structure
            if ($shouldHaveTrailingSlash) {
                return rtrim($id, '/') . '/';
            } else {
                return rtrim($id, '/');
            }
        }

        // 1. LẤY DỮ LIỆU ĐA NGÔN NGỮ TỪ HỆ THỐNG
        $currentLocale = $lang ?? frontend_locale(); // ví dụ 'vi' hoặc 'en'
        
        // 2. CHUẨN BỊ ĐỐI TƯỢNG DATA (MODEL INSTANCE)
        $data = null;

        if (is_object($id)) {
            $data = $id;
        } elseif (is_numeric($id)) {
            $model = apply_filters('get_permalink_model_class', null, $post_type);

            if (!$model) {
                $class = ucfirst($post_type) . 'Model';
                $model = "\\BmAdmin\\Modules\\" . ucfirst($post_type) . "\\Models\\$class";
            }

            if (class_exists($model)) {
                $data = $model::find($id);
            }
        } elseif (is_string($id)) {
            $slug = trim($id, '/');
            
            // VỊ TRÍ FILTER 1: Dành cho trường hợp truyền vào chuỗi $id là một slug tĩnh
            $slug = apply_filters('get_permalink_path', $slug, $id, $post_type, $currentLocale);
            
            $path = bm_apply_lang_prefix($slug, $currentLocale);
            $url = url($path);

            // Chuẩn hóa trailing slash cho chuỗi slug tĩnh
            if ($url === url('/')) {
                return $url;
            }
            return $shouldHaveTrailingSlash ? (rtrim($url, '/') . '/') : rtrim($url, '/');
        }

        // 3. XỬ LÝ BUILD ĐƯỜNG DẪN THEO TỪNG POST_TYPE & PERMALINK STRUCTURE
        if ($data && !empty($data->slug)) {
            $innerPath = ltrim($data->slug, '/');
            $useLang = !empty($data->lang) ? $data->lang : $currentLocale;

            // --- TRƯỜNG HỢP: BÀI VIẾT (POST) ---
            if ($post_type === 'post') {
                $postId = $data->id;
                $postName = $data->slug;
                $categorySlug = '';

                if (str_contains($structure, '%category%') && isset($data->categories)) {
                    $primaryCategory = $data->categories->where('pivot.is_primary', 1)->first() ?: $data->categories->first();
                    if ($primaryCategory) {
                        $categorySlug = $primaryCategory->slug;
                    }
                }

                if (empty($categorySlug)) {
                    $structure = str_replace('%category%/', '', $structure);
                    $structure = str_replace('%category%', '', $structure);
                }

                $replacements = [
                    '%post_id%'  => $postId,
                    '%category%' => $categorySlug,
                    '%postname%' => $postName,
                ];
                $innerPath = str_replace(array_keys($replacements), array_values($replacements), $structure);
                $innerPath = trim($innerPath, '/');

                $postBase = get_option('post_slug');
                if (!empty($postBase)) {
                    $innerPath = trim($postBase, '/') . '/' . $innerPath;
                }
            } 
            // --- TRƯỜNG HỢP: CÁC POST TYPE KHÁC (PRODUCT, PAGE,...) ---
            else {
                // Nếu là page tĩnh và ID trùng khớp với ID trang chủ hiện tại
                if ($post_type === 'page' && (int)$data->id === (int)get_option('page_on_front')) {
                    $innerPath = ''; 
                } else {
                    $slugBase = get_option($post_type . '_slug');
                    if (!empty($slugBase)) {
                        $innerPath = trim($slugBase, '/') . '/' . $innerPath;
                    }
                }
            }

            // VỊ TRÍ FILTER 2
            $innerPath = apply_filters('get_permalink_path', $innerPath, $data, $post_type, $useLang);

            // 4. ĐÓNG GÓI VỚI PREFIX NGÔN NGỮ & TRẢ VỀ URL FULL
            $finalPath = bm_apply_lang_prefix($innerPath, $useLang);
            $url = empty($finalPath) ? url('/') : url('/' . ltrim($finalPath, '/'));
            
            if ($url === url('/')) {
                return $url;
            }

            // Trả về có hoặc không có dấu / ở cuối dựa theo permalink_structure
            return $shouldHaveTrailingSlash ? (rtrim($url, '/') . '/') : rtrim($url, '/');
        }

        return '';
    }
}

// 2. Tối ưu get_the_permalink() dùng chung get_permalink() để không duplicate logic query PageModel:
if (!function_exists('get_the_permalink')) {
    function get_the_permalink($id)
    {
        return get_permalink($id, 'page');
    }
}

if (!function_exists('get_the_ID')) {
    function get_the_ID() {
        return config('current_post_id', null);
    }
}

if (!function_exists('get_the_title')) {
    /**
     * Lấy tiêu đề của page/post (hoặc object hiện tại nếu không truyền $id)
     *
     * @param int|object|null $id
     * @param string $post_type
     * @return string
     */
    function get_the_title($id = null, string $post_type = 'page'): string
    {
        if (empty($id)) {
            $queried = get_queried_object();
            if (is_object($queried) && isset($queried->title)) {
                return (string) $queried->title;
            }
            return '';
        }

        if (is_object($id)) {
            return (string) ($id->title ?? '');
        }

        if (is_numeric($id)) {
            $model = apply_filters('get_permalink_model_class', null, $post_type);

            if (!$model) {
                $class = ucfirst($post_type) . 'Model';
                $model = "\\BmAdmin\\Modules\\" . ucfirst($post_type) . "\\Models\\$class";
            }

            if (class_exists($model)) {
                $item = $model::find($id);
                if ($item && isset($item->title)) {
                    return (string) $item->title;
                }
            }
        }

        return '';
    }
}

if (!function_exists('get_queried_object')) {
    /**
     * Lấy đối tượng (Object Model) hiện tại đang truy vấn dựa trên URL/Route
     */
    function get_queried_object() {
        // 1. Lấy trực tiếp object đã được set từ các Controller của Core
        $object = config('queried_object');

        // 2. Bắn Filter để Plugin (ví dụ: WooCommerce/Product) tự register/override object của nó
        return apply_filters('bm_get_queried_object', $object);
    }
}

if (!function_exists('get_queried_object_id')) {
    /**
     * Lấy ID của đối tượng hiện tại
     */
    function get_queried_object_id() {
        $object = get_queried_object();
        
        if ($object && isset($object->id)) {
            return (int) $object->id;
        }

        // Fallback theo các config ID cơ bản của Core
        if (is_page()) return config('current_page_id');
        if (is_single()) return config('current_post_id');
        if (is_category()) return config('current_category_id');
        if (is_tag()) return config('current_tag_id');
        
        return apply_filters('bm_get_queried_object_id', null);
    }
}

if (!function_exists('frontend_locale')) {
    /**
     * Lấy mã ngôn ngữ hiện tại đang chạy (vi, en, ja...)
     */
    function frontend_locale()
    {
        return app()->getLocale(); 
        // Hoặc: return \Illuminate\Support\Facades\App::getLocale();
    }
}

if (!function_exists('frontend_html_locale')) {
    /**
     * Lấy chuẩn locale định danh HTML (vi-VN, en-US...) của ngôn ngữ hiện tại
     */
    function frontend_html_locale()
    {
        $currentCode = app()->getLocale(); // lấy vi, en từ Laravel
        
        // 🔹 Kiểm tra nếu plugin tắt (hàm không tồn tại) thì trả về mã code hiện tại của app luôn
        if (!function_exists('pll_get_languages_data')) {
            return config('app.fallback_locale', $currentCode); // Hoặc trả về 'vi-VN' cố định tùy bạn thiết lập
        }

        // Lấy trọn bộ danh sách ngôn ngữ từ Cache duy nhất khi plugin đang bật
        $languages = pll_get_languages_data()['collection']; 
        
        // Tìm bản ghi trùng với code hiện tại
        $currentLang = $languages->where('code', $currentCode)->first();
        
        // Trả về locale (vi-VN), nếu không thấy thì backup về chính cái code hoặc config
        return $currentLang?->locale ?? $currentCode;
    }
}

if (!function_exists('bm_flash')) {
    /**
     * Lưu flash message vào session.
     *
     * @param string|array $key   Tên key hoặc mảng [key => message]
     * @param string|null  $value Nội dung message nếu $key là string
     * @return void
     */
    function bm_flash($key, $value = null)
    {
        if (is_array($key)) {
            foreach ($key as $k => $v) {
                session()->flash($k, $v);
            }
        } else {
            session()->flash($key, $value);
        }
    }
}

if (!function_exists('bm_old')) {
    function bm_old($key, $default = '') {
        $old = session('bm_old') ?: [];
        // Hỗ trợ key dạng 'a.b' nếu cần
        if (strpos($key, '.') !== false) {
            $parts = explode('.', $key);
            $val = $old;
            foreach ($parts as $p) {
                if (!is_array($val) || !array_key_exists($p, $val)) return $default;
                $val = $val[$p];
            }
            return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
        }
        return isset($old[$key]) ? htmlspecialchars($old[$key], ENT_QUOTES, 'UTF-8') : $default;
    }
}

// bm_redirect
if (!function_exists('bm_redirect')) {
    /**
     * Chuyển hướng (redirect) người dùng đến URL mới.
     *
     * @param string $uri     Đường dẫn hoặc URL muốn chuyển hướng đến
     * @param string $method  Phương thức chuyển hướng: 'auto', 'location' hoặc 'refresh'
     * @param int    $code    Mã trạng thái HTTP (301, 302, 303, 307...)
     * @return void
     */
    function bm_redirect($uri = '', $method = 'auto', $code = NULL)
    {
        // Save session trước khi thoát
        if (function_exists('session')) {
            session()->save();
        }

        // Nếu $uri không phải là URL tuyệt đối (http:// hoặc https://)
        if (!preg_match('#^(\w+:)?//#i', $uri)) {
            // thì gắn thêm home_url() vào để tạo thành URL tuyệt đối
            $uri = \Illuminate\Support\Facades\URL::to($uri);

            // Nếu là trang chủ thì thêm dấu `/` ở cuối (nếu thiếu)
            if (rtrim($uri, '/') === \Illuminate\Support\Facades\URL::to('')) {
                $uri .= '/';
            }
        }

        // Nếu server là Microsoft-IIS và method là 'auto' → đổi thành 'refresh'
        // vì một số bản IIS cũ không xử lý tốt Location header
        if (
            $method === 'auto' &&
            isset($_SERVER['SERVER_SOFTWARE']) &&
            strpos($_SERVER['SERVER_SOFTWARE'], 'Microsoft-IIS') !== false
        ) {
            $method = 'refresh';
        }

        // Nếu không phải 'refresh' và không truyền mã code hợp lệ (301, 302,...)
        elseif ($method !== 'refresh' && (empty($code) || !is_numeric($code))) {
            // Nếu là HTTP/1.1 và có phương thức POST → dùng 303 (chuẩn Post/Redirect/Get)
            if (
                isset($_SERVER['SERVER_PROTOCOL'], $_SERVER['REQUEST_METHOD']) &&
                $_SERVER['SERVER_PROTOCOL'] === 'HTTP/1.1'
            ) {
                $code = ($_SERVER['REQUEST_METHOD'] !== 'GET') ? 303 : 307;
            } else {
                // Ngược lại, dùng 302 (tạm thời)
                $code = 302;
            }
        }

        if (headers_sent()) {
            echo "<script>window.location.href='" . addslashes($uri) . "';</script>";
            exit;
        }

        // Thực hiện redirect theo phương thức đã chọn
        switch ($method) {
            case 'refresh':
                // Dùng meta Refresh → hiếm khi dùng, nhưng đôi khi cần cho trình duyệt cũ/IIS
                header('Refresh:0;url=' . $uri);
                break;

            default:
                // Dùng header Location tiêu chuẩn kèm HTTP code (301, 302, v.v.)
                header('Location: ' . $uri, true, $code);
                break;
        }

        // Dừng thực thi ngay sau khi chuyển hướng
        exit;
    }
}

if (!function_exists('bm_preload_font')) {
    function bm_preload_font($path, $type = 'font/woff2')
    {
        echo '<link rel="preload" href="' . url($path) . '" as="font" type="' . $type . '" crossorigin>';
    }
}