<?php
namespace BmContent\Plugins\BmLang\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use BmAdmin\Modules\Page\Models\PageModel;

class Client
{   
    public static function init() {
        add_filter('bm_global_middlewares', [self::class, 'bm_global_middlewares']);
        add_filter('pll_get_other_languages_regex', [self::class, 'pll_get_other_languages_regex']);
        add_filter('pll_get_active_languages_regex', [self::class, 'pll_get_active_languages_regex']);
        add_filter('pll_is_default_language', [self::class, 'pll_is_default_language'], 10, 2);
        add_filter('home_url', [self::class, 'pll_home_url'], 10, 2);
        add_filter('category_filter_by_lang', [self::class, 'category_filter_by_lang'], 10, 2);
        add_filter('get_category_link_path', [self::class, 'category_link'], 10, 2);
        add_filter('posts_filter_by_lang', [self::class, 'posts_filter_by_lang'], 10, 2);
        add_filter('validate_object_language', [self::class, 'validate_object_language'], 10, 4);
        add_filter('get_front_page_translation', [self::class, 'get_front_page_translation'], 10, 2);
        add_filter('get_translation_by_slug', [self::class, 'get_translation_by_slug'], 10, 2);
        add_filter('get_slug_by_translation', [self::class, 'get_slug_by_translation']);
        add_filter('pll_resolve_slug', [self::class, 'pll_resolve_slug'], 10, 3);
        add_action('bm_head', [self::class, 'bm_head'], 10, 3);
        add_filter('get_permalink_path', [self::class, 'get_permalink_path'], 10, 4);
    }

    public static function get_permalink_path($innerPath, $data, $post_type, $useLang = null) {
        // 🛡️ BẢO VỆ: Nếu $data là chuỗi (gọi từ Filter 1) hoặc không phải object chứa id, bỏ qua luôn
        if (!is_object($data) || !isset($data->id)) {
            return $innerPath;
        }

        // Chỉ xử lý nếu đối tượng là Trang tĩnh (page) và hệ thống đang cấu hình hiển thị trang chủ dạng Page
        if ($post_type === 'page' && get_option('show_on_front') === 'page') {
            $frontPageId = (int)get_option('page_on_front');

            // Lúc này chắc chắn $data->id an toàn, không lo lỗi "Read property id on string"
            if ((int)$data->id === $frontPageId) {
                return '';
            }

            // Kiểm tra xem trang này có phải là bản dịch của trang chủ không
            $frontGroup = DB::table('bm_translations')
                ->where('object_type', 'page')
                ->where('object_id', $frontPageId)
                ->value('translation_group');

            if ($frontGroup) {
                $isFrontPageTranslation = DB::table('bm_translations')
                    ->where('translation_group', $frontGroup)
                    ->where('object_type', 'page')
                    ->where('object_id', $data->id)
                    ->exists();

                if ($isFrontPageTranslation) {
                    return ''; // Triệt tiêu slug về rỗng nếu đúng là trang chủ bản dịch!
                }
            }
        }

        return $innerPath;
    }

    // 🔹 HOOK TỰ ĐỘNG THÊM CÁC THẺ ALTERNATE HREFLANG VÀ OG:LOCALE:ALTERNATE VÀO HEAD
    public static function bm_head() {
        $languagesData = pll_get_languages_data();
        $languages = $languagesData['collection'] ?? [];
        $defaultLang = $languagesData['default_code'] ?? 'vi';
        $currentLang = frontend_locale() ?: $defaultLang;

        // 1. Vòng lặp 1: Chỉ render tất cả các thẻ link alternate & x-default
        foreach ($languages as $langObj) {
            $lng = $langObj->code;
            $url = get_translated_url($lng); 
            if (empty($url)) continue;

            echo '<link rel="alternate" href="' . e($url) . '" hreflang="' . e($lng) . '" />' . "\n";

            if (!empty($langObj->is_default)) {
                echo '<link rel="alternate" href="' . e($url) . '" hreflang="x-default" />' . "\n";
            }
        }

        // 2. Vòng lặp 2: Chỉ render các thẻ og:locale:alternate phía dưới
        foreach ($languages as $langObj) {
            $lng = $langObj->code;
            $url = get_translated_url($lng); 
            if (empty($url)) continue;

            if ($lng !== $currentLang) {
                $ogLocale = str_replace('-', '_', $langObj->locale);
                echo '<meta property="og:locale:alternate" content="' . e($ogLocale) . '" />' . "\n";
            }
        }
    }

    /**
     * 🔹 Lấy bản dịch của trang chủ theo lang
     */
    public static function get_front_page_translation($pageId, $lang) {
        $currentTrans = DB::table('bm_translations')
            ->where('object_type', 'page')
            ->where('object_id', $pageId)
            ->first();

        if (!$currentTrans) return null;

        $translated = DB::table('bm_translations')
            ->where('object_type', 'page')
            ->where('translation_group', $currentTrans->translation_group)
            ->where('lang', $lang)
            ->first();

        if ($translated) return PageModel::find($translated->object_id);
        return null;
    }

    public static function get_translation_by_slug($slug, $lang = null) {
        // Mặc định Core chỉ có các thực thể cơ bản này
        $tables = [
            'post'          => 'bm_posts',
            'page'          => 'bm_pages',
            'post_category' => 'bm_post_categories',
        ];

        // 🔹 CHO PHÉP PLUGIN KHÁC ĐĂNG KÝ THÊM BẢNG (Ví dụ: Woocommerce)
        $tables = apply_filters('pll_register_translation_tables', $tables);

        $object = null;

        // Tìm slug trong tất cả bảng
        foreach ($tables as $type => $table) {
            // Kiểm tra xem bảng có tồn tại trong DB không để an toàn tuyệt đối
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) continue;

            $row = DB::table($table)->where('slug', $slug)->first();
            if ($row) {
                $object = (object)[
                    'object_id'   => $row->id,
                    'object_type' => $type,
                ];
                break;
            }
        }

        if (!$object) return null;

        // Tìm record trong bm_translations
        $base = DB::table('bm_translations')
            ->where('object_type', $object->object_type)
            ->where('object_id', $object->object_id)
            ->first();

        if (!$base) return null;

        if (!$lang) return $base;

        return DB::table('bm_translations')
            ->where('translation_group', $base->translation_group)
            ->where('lang', $lang)
            ->first();
    }

    public static function get_slug_by_translation($translation) {
        $tables = [
            'post'          => 'bm_posts',
            'page'          => 'bm_pages',
            'post_category' => 'bm_post_categories',
        ];

        // 🔹 CHO PHÉP PLUGIN KHÁC ĐĂNG KÝ THÊM BẢNG
        $tables = apply_filters('pll_register_translation_tables', $tables);

        $table = $tables[$translation->object_type] ?? null;
        if (!$table || !\Illuminate\Support\Facades\Schema::hasTable($table)) return null;

        $row = DB::table($table)->where('id', $translation->object_id)->first();

        return $row ? $row->slug : null;
    }

    public static function pll_resolve_slug($slug, $type, $lang) {
        // 1. Lấy trạng thái cấu hình strip base của category
        $isStripCategoryActive = get_option('strip_category_base_active') == 1;

        $baseSlugs = [
            'post'          => get_option('post_slug'),
            'page'          => '',
            // Nếu đã gỡ base, thì đối với post_category, base coi như bằng rỗng ''
            'post_category' => $isStripCategoryActive ? '' : (get_option('category_base') ?: 'category'),
        ];

        // 🔹 CHO PHÉP PLUGIN KHÁC ĐĂNG KÝ BASE SLUG
        $baseSlugs = apply_filters('pll_register_base_slugs', $baseSlugs);

        // Nếu type truyền vào không được định nghĩa hoặc đăng ký, bỏ qua luôn
        if (!array_key_exists($type, $baseSlugs)) return null;

        $base = $baseSlugs[$type] ?? '';

        // --- ĐOẠN XỬ LÝ ĐƯỢC CẬP NHẬT ---
        if ($type === 'post_category' && $isStripCategoryActive) {
            // Nếu cấu hình gỡ base đang BẬT, nhưng user lại cố tình truy cập URL chứa cấu trúc cũ 'category/'
            $oldBase = get_option('category_base') ?: 'category';
            if (str_starts_with($slug, $oldBase . '/')) {
                // Ngắt flow tại đây để ép FrontendRouterController xử lý redirect 301 ở luồng ngoài
                return null; 
            }
        }

        if ($base) {
            if (!str_starts_with($slug, $base.'/')) {
                return null; 
            }
            $slug = substr($slug, strlen($base) + 1);
        }
        // --- HẾT ĐOẠN CẬP NHẬT ---

        $map = [
            'post'          => 'bm_posts',
            'page'          => 'bm_pages',
            'post_category' => 'bm_post_categories',
        ];

        // 🔹 CHO PHÉP PLUGIN KHÁC ĐĂNG KÝ MAP BẢNG RESOLVE
        $map = apply_filters('pll_register_translation_tables', $map);

        $table = $map[$type] ?? null;
        if (!$table || !\Illuminate\Support\Facades\Schema::hasTable($table)) return null;

        $row = DB::table('bm_translations')
            ->where('object_type', $type)
            ->where('lang', $lang)
            ->join($table, 'bm_translations.object_id', '=', "$table.id")
            ->where("$table.slug", $slug)
            ->select("$table.slug")
            ->first();

        return $row ? $row->slug : null;
    }

    // Đẩy Middleware của plugin vào core một cách động
    public static function bm_global_middlewares($middlewares) {
        array_unshift($middlewares, \BmContent\Plugins\BmLang\Middleware\SetFrontendLocaleMiddleware::class);
        return $middlewares;
    }

    // Hook trả về regex của các ngôn ngữ phụ (vd: "en|ja|zh")
    public static function pll_get_other_languages_regex() {
        return pll_get_languages_data()['other_regex'];
    }

    // Hook trả về tất cả các ngôn ngữ đang kích hoạt (vd: "vi|en|ja")
    public static function pll_get_active_languages_regex() {
        return pll_get_languages_data()['active_regex'];
    }

    // Hook kiểm tra xem mã ngôn ngữ truyền vào có phải mặc định không
    public static function pll_is_default_language() {
        return in_array($langCode, pll_get_languages_data()['defaults_map']);
    }

    /**
     * 🟢 Hook xử lý query lọc bài viết theo ngôn ngữ cho hàm get_posts()
     */
    public static function posts_filter_by_lang($query, $args) {
        $lang = $args['lang'] ?? frontend_locale();
        if (!$lang) return $query;

        return $query->join('bm_translations', function ($join) use ($lang) {
            $join->on('bm_translations.object_id', '=', 'bm_posts.id')
                ->where('bm_translations.object_type', '=', 'post')
                ->where('bm_translations.lang', '=', $lang);
        });
    }

    /**
     * 🟢 Hook kiểm tra tính hợp lệ về ngôn ngữ của object khi truy cập Controller
     */
    public static function validate_object_language($isValid, $objectId, $objectType, $currentRouteLang) {
        if (!function_exists('get_translation')) {
            return $isValid;
        }

        $currentTranslation = get_translation($objectId, $objectType);
        if ($currentTranslation && $currentTranslation->lang !== $currentRouteLang) {
            return false; // Sai ngôn ngữ -> Báo 404 ở Controller
        }

        return true;
    }

    // Thêm filter xử lý chuỗi URL thông qua hàm add_filter của bạn
    public static function category_link($url, $category) {
        $base = trim(get_option('category_base') ?: 'category', '/');
    
        // Nếu cài đặt cấu hình hoặc plugin yêu cầu xóa category base
        if ($base && get_option('strip_category_base_active')) {
            $url = str_replace($base . '/', '', $url);
        }
        
        return $url;
    }

    // Thêm filter lọc ngôn ngữ danh mục thông qua hàm add_filter của bạn
    public static function category_filter_by_lang($query, $lang) {
        return $query->join('bm_translations', function ($join) use ($lang) {
            $join->on('bm_translations.object_id', '=', 'bm_post_categories.id') 
                ->where('bm_translations.object_type', '=', 'post_category')
                ->where('bm_translations.lang', '=', $lang);
        })
        // 🟢 Sửa .name thành .title
        ->orderBy('bm_post_categories.title'); 
    }

    public static function pll_home_url($url, $path) {
        // Nếu đang ở Admin và không muốn đổi link frontend theo locale, có thể return $url ngay
        // if (is_admin()) { return $url; }

        $lang = frontend_locale(); 
        $hideDefaultLang = get_option('hide_default_lang') == 1;

        $pllData = function_exists('pll_get_languages_data') ? pll_get_languages_data() : null;
        $defaultLang = $pllData ? $pllData['default_code'] : 'vi';

        $shouldAddPrefix = !$hideDefaultLang || ($lang !== $defaultLang);
        $baseUrl = rtrim(url('/'), '/');
        $cleanPath = trim($path, '/');

        // Xây dựng lại base URL có chứa prefix ngôn ngữ nếu cần
        if ($shouldAddPrefix) {
            $url = $cleanPath ? "$baseUrl/$lang/$cleanPath" : "$baseUrl/$lang";
        } else {
            $url = $cleanPath ? "$baseUrl/$cleanPath" : $baseUrl;
        }

        // Chuẩn hóa dấu / ở cuối dựa theo trang chủ hay trang con & permalink structure
        if (empty($cleanPath)) {
            return rtrim($url, '/') . '/';
        }

        $structure = get_option('permalink_structure', '/%postname%/');
        $shouldHaveTrailingSlash = str_ends_with(rtrim($structure, ' '), '/');

        return $shouldHaveTrailingSlash ? (rtrim($url, '/') . '/') : rtrim($url, '/');
    }
}