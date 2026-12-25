<?php
namespace BmContent\Plugins\BmLang\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use BmAdmin\Modules\Page\Models\PageModel;
use BmContent\Plugins\BmLang\Middleware\SetFrontendLocaleMiddleware;

class Client
{
    public static function init()
    {
        add_filter('bm_global_middlewares', [self::class, 'bm_global_middlewares']);
        add_action('bm_head', [self::class, 'bm_head']);

        // Định tuyến
        add_filter('pll_get_active_languages_regex', [self::class, 'pll_get_active_languages_regex']);
        add_filter('pll_is_default_language', [self::class, 'pll_is_default_language'], 10, 2);
        add_filter('pll_resolve_slug', [self::class, 'pll_resolve_slug'], 10, 3);
        add_filter('get_translation_by_slug', [self::class, 'get_translation_by_slug'], 10, 2);
        add_filter('get_front_page_translation', [self::class, 'get_front_page_translation'], 10, 2);
        add_filter('validate_object_language', [self::class, 'validate_object_language'], 10, 4);

        // Đường dẫn
        add_filter('home_url', [self::class, 'home_url'], 10, 2);
        add_filter('get_permalink_path', [self::class, 'get_permalink_path'], 10, 3);
        add_filter('get_category_link_path', [self::class, 'category_link']);

        // Lọc danh sách theo ngôn ngữ
        add_filter('category_filter_by_lang', [self::class, 'category_filter_by_lang'], 10, 2);
        add_filter('posts_filter_by_lang', [self::class, 'posts_filter_by_lang'], 10, 2);
    }

    /** Middleware đặt ngôn ngữ phải chạy trước các middleware khác */
    public static function bm_global_middlewares($middlewares)
    {
        return [SetFrontendLocaleMiddleware::class, ...$middlewares];
    }

    /** Thẻ hreflang và og:locale:alternate */
    public static function bm_head()
    {
        $links = $locales = '';

        foreach (pll_get_languages_data()['collection'] as $language) {
            if (!$url = get_translated_url($language->code)) {
                continue;
            }

            $links .= '<link rel="alternate" href="' . e($url) . '" hreflang="' . e($language->code) . '" />' . "\n";

            if ($language->is_default) {
                $links .= '<link rel="alternate" href="' . e($url) . '" hreflang="x-default" />' . "\n";
            }

            if ($language->code !== frontend_locale()) {
                $locales .= '<meta property="og:locale:alternate" content="' . e(str_replace('-', '_', $language->locale)) . '" />' . "\n";
            }
        }

        echo $links . $locales;
    }

    /* ---------------------------------------------------------------------
     *  Định tuyến
     * ------------------------------------------------------------------ */

    /** Vd: "vi|en|ja" */
    public static function pll_get_active_languages_regex()
    {
        return pll_get_languages_data()['active_regex'];
    }

    public static function pll_is_default_language($isDefault, $lang)
    {
        return in_array($lang, pll_get_languages_data()['defaults_map'], true);
    }

    /** Bảng tìm theo slug, plugin khác đăng ký thêm qua filter */
    private static function tables(): array
    {
        return array_filter(apply_filters('pll_register_translation_tables', [
            'post'          => 'bm_posts',
            'page'          => 'bm_pages',
            'post_category' => 'bm_post_categories',
        ]), 'bm_has_table');
    }

    /** Dòng bản dịch của nội dung có slug này (hoặc bản cùng nhóm ở ngôn ngữ $lang) */
    public static function get_translation_by_slug($slug, $lang = null)
    {
        foreach (self::tables() as $type => $table) {
            if (!$id = DB::table($table)->where('slug', $slug)->value('id')) {
                continue;
            }

            $translation = Translations::query($type)->where('object_id', $id)->first();

            return $translation && $lang
                ? Translations::query($type)->where('translation_group', $translation->translation_group)->where('lang', $lang)->first()
                : $translation;
        }

        return null;
    }

    /** Slug thật của nội dung nếu đường dẫn khớp loại $type ở ngôn ngữ $lang */
    public static function pll_resolve_slug($slug, $type, $lang)
    {
        $categoryBase = get_option('category_base') ?: 'category';
        $stripBase    = get_option('strip_category_base_active') == 1;

        $bases = apply_filters('pll_register_base_slugs', [
            'post'          => get_option('post_slug'),
            'page'          => '',
            'post_category' => $stripBase ? '' : $categoryBase,
        ]);

        $table = self::tables()[$type] ?? null;

        if (!$table || !array_key_exists($type, $bases)) {
            return null;
        }

        // Đã gỡ base mà vẫn vào bằng đường dẫn cũ: để router bên ngoài xử lý
        if ($type === 'post_category' && $stripBase && str_starts_with($slug, $categoryBase . '/')) {
            return null;
        }

        if ($base = $bases[$type]) {
            if (!str_starts_with($slug, $base . '/')) {
                return null;
            }
            $slug = substr($slug, strlen($base) + 1);
        }

        return DB::table($table)
            ->where('slug', $slug)
            ->whereIn('id', Translations::query($type)->where('lang', $lang)->select('object_id'))
            ->value('slug');
    }

    /** Trang chủ theo ngôn ngữ */
    public static function get_front_page_translation($pageId, $lang)
    {
        $siblings = Translations::siblings('page', $pageId);
        // Trang chưa gắn ngôn ngữ nào thì dùng chung cho mọi ngôn ngữ
        $translatedId = $siblings ? ($siblings[$lang] ?? null) : $pageId;

        return $translatedId ? PageModel::find($translatedId) : null;
    }

    /** Nội dung không đúng ngôn ngữ của đường dẫn thì báo 404 */
    public static function validate_object_language($isValid, $objectId, $objectType, $currentRouteLang)
    {
        $translation = get_translation($objectId, $objectType);

        return !$translation || $translation->lang === $currentRouteLang;
    }

    /* ---------------------------------------------------------------------
     *  Đường dẫn
     * ------------------------------------------------------------------ */

    public static function home_url($url, $path)
    {
        $lang    = frontend_locale();
        $isHome  = trim($path, '/') === '';
        $showLang = get_option('hide_default_lang') != 1 || $lang !== pll_get_languages_data()['default_code'];

        $url = implode('/', array_filter([rtrim(url('/'), '/'), $showLang ? $lang : '', trim($path, '/')], 'strlen'));

        return $isHome || str_ends_with(rtrim(get_option('permalink_structure', '/%postname%/')), '/') ? $url . '/' : $url;
    }

    /** Trang chủ và các bản dịch của nó không có slug */
    public static function get_permalink_path($path, $data, $post_type)
    {
        if ($post_type !== 'page' || !isset($data->id) || get_option('show_on_front') !== 'page') {
            return $path;
        }

        $frontPageId = (int) get_option('page_on_front');

        return $data->id == $frontPageId || in_array($data->id, Translations::siblings('page', $frontPageId)) ? '' : $path;
    }

    public static function category_link($url)
    {
        $base = trim(get_option('category_base') ?: 'category', '/');

        return get_option('strip_category_base_active') ? str_replace($base . '/', '', $url) : $url;
    }

    /* ---------------------------------------------------------------------
     *  Lọc danh sách theo ngôn ngữ
     * ------------------------------------------------------------------ */

    public static function category_filter_by_lang($query, $lang)
    {
        return self::join_lang($query, 'post_category', $lang)->orderBy('bm_post_categories.title');
    }

    public static function posts_filter_by_lang($query, $args)
    {
        return self::join_lang($query, 'post', $args['lang'] ?? frontend_locale());
    }

    private static function join_lang($query, string $type, $lang)
    {
        return $query->join('bm_translations', fn ($join) => $join
            ->on('bm_translations.object_id', '=', Translations::TABLES[$type] . '.id')
            ->where('bm_translations.object_type', $type)
            ->where('bm_translations.lang', $lang));
    }
}
