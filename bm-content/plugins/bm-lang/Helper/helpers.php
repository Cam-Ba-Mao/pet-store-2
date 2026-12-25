<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmLang\Classes\Translations;
use Illuminate\Support\Facades\DB;

/* =========================================================================
 *  NGÔN NGỮ
 * ========================================================================= */

if (!function_exists('pll_get_languages_data')) {
    /**
     * Dữ liệu cấu hình ngôn ngữ, lưu cache tới khi có thay đổi
     *
     * @param bool $all true: toàn bộ ngôn ngữ (Admin), false: chỉ ngôn ngữ đang bật (Frontend)
     */
    function pll_get_languages_data($all = false)
    {
        static $loaded = [];

        $key = $all ? 'all' : 'active';

        return $loaded[$key] ??= cache()->rememberForever("pll_languages_data_{$key}", function () use ($all) {
            $languages = DB::table('bm_languages')
                ->when(!$all, fn ($query) => $query->where('status', 1))
                ->orderByDesc('is_default')
                ->get();

            $defaults = $languages->where('is_default', 1)->pluck('code');
            $others   = $languages->where('is_default', 0)->pluck('code');

            return [
                'collection'   => $languages,
                'default_code' => $defaults->first() ?? 'vi',
                'defaults_map' => $defaults->all(),
                'other_codes'  => $others->all(),
                'other_regex'  => $others->implode('|') ?: 'd-u-m-m-y',
                'active_regex' => $languages->pluck('code')->implode('|') ?: 'vi',
            ];
        });
    }
}

if (!function_exists('pll_default_language')) {
    function pll_default_language(): string
    {
        return pll_get_languages_data(true)['default_code'];
    }
}

if (!function_exists('pll_clear_languages_cache')) {
    function pll_clear_languages_cache()
    {
        cache()->forget('pll_languages_data_active');
        cache()->forget('pll_languages_data_all');
    }
}

if (!function_exists('pll_flag_url')) {
    /** URL ảnh cờ của 1 ngôn ngữ (dòng trong bm_languages) */
    function pll_flag_url($language): string
    {
        return plugin_url('bm-lang/assets/images/flags/' . ($language->icon ?: $language->code . '.png'));
    }
}

if (!function_exists('getFlagList')) {
    /** Danh sách cờ để chọn: [file ảnh => tên] */
    function getFlagList(): array
    {
        return [
            'vn.png' => 'Tiếng Việt',
            'us.png' => 'English (US)',
            'jp.png' => '日本語',
            'cn.png' => '简体中文',
            'de.png' => 'Tiếng Đức',
        ];
    }
}

/* =========================================================================
 *  BẢN DỊCH
 * ========================================================================= */

if (!function_exists('get_translation')) {
    /**
     * Lấy dòng bản dịch của 1 object (hoặc bản đầu tiên tìm thấy trong nhiều object)
     *
     * @param int|array|\Illuminate\Support\Collection $object_id
     */
    function get_translation($object_id, $object_type, $lang = null)
    {
        $ids = collect($object_id)->all();

        if (!$ids) {
            return null;
        }

        return Translations::query($object_type)
            ->whereIn('object_id', $ids)
            ->when($lang, fn ($query) => $query->where('lang', $lang), fn ($query) => $query->orderByDesc('is_default'))
            ->first();
    }
}

if (!function_exists('update_language_object_type')) {
    /**
     * Lưu ngôn ngữ của object + các bản dịch được chọn trên form (translations[mã ngôn ngữ] = id)
     *
     * @param int|null $groupId Nhóm dịch cần gắn vào, bỏ trống để giữ nhóm hiện tại hoặc tạo nhóm mới
     */
    function update_language_object_type(int $objectId, string $objectType, ?string $lang, $groupId = null)
    {
        Translations::save($objectType, $objectId, $lang, $groupId, (array) request()->input('translations', []));
    }
}

/* =========================================================================
 *  GIAO DIỆN NGOÀI SITE
 * ========================================================================= */

if (!function_exists('pll_language_home_url')) {
    /** Trang chủ của 1 ngôn ngữ, luôn có dấu / ở cuối */
    function pll_language_home_url(string $lang): string
    {
        return rtrim(url(bm_apply_lang_prefix('', $lang)), '/') . '/';
    }
}

if (!function_exists('get_translated_url')) {
    /**
     * URL bản dịch của trang đang xem, null nếu chưa có bản dịch
     *
     * @param string $lng Mã ngôn ngữ đích (vd: 'vi', 'en', 'ja')
     */
    function get_translated_url($lng)
    {
        if (is_front_page()) {
            $frontPageId = (int) get_option('page_on_front');

            return !$frontPageId || isset(Translations::siblings('page', $frontPageId)[$lng])
                ? pll_language_home_url($lng)
                : null;
        }

        // Loại nội dung đang xem => model tương ứng
        [$type, $model] = match (true) {
            is_page()                => ['page', \BmAdmin\Modules\Page\Models\PageModel::class],
            is_singular('product')   => ['product', \BmContent\Plugins\Woocommerce\Models\ProductModel::class],
            is_single()              => ['post', \BmAdmin\Modules\Post\Models\PostModel::class],
            is_category()            => ['post_category', \BmAdmin\Modules\Post\Models\PostCategoryModel::class],
            is_tag()                 => ['post_tag', \BmAdmin\Modules\Post\Models\TagModel::class],
            function_exists('is_product_category') && is_product_category()
                                     => ['product_category', \BmContent\Plugins\Woocommerce\Models\ProductCategoryModel::class],
            default                  => [null, null],
        };

        if ($type && $id = get_queried_object_id()) {
            $translatedId = Translations::siblings($type, $id)[$lng] ?? null;
            $object       = $translatedId ? $model::find($translatedId) : null;

            if (!$object || ($type === 'post' && $object->status !== 'publish')) {
                return null;
            }

            $object->lang = $lng;

            return match ($type) {
                'page', 'post', 'product' => get_permalink($object, $type),
                'post_tag'                => rtrim(get_tag_link($object, $lng), '/') . '/',
                default                   => rtrim(get_category_link($object, $lng), '/') . '/',
            };
        }

        if (is_search()) {
            $key     = request()->has('s') || !request()->has('q') ? 's' : 'q';
            $keyword = (string) request()->input($key, '');

            return pll_language_home_url($lng) . ($keyword !== '' ? "?{$key}=" . urlencode($keyword) : '');
        }

        return null;
    }
}

if (!function_exists('pll_the_languages')) {
    /**
     * Bộ chuyển đổi ngôn ngữ ngoài giao diện
     *
     * @param array $args dropdown, show_names, show_flags, hide_current, echo, raw (trả về mảng dữ liệu)
     * @return array|string|void
     */
    function pll_the_languages($args = [])
    {
        $args = array_merge([
            'dropdown'     => 0,
            'show_names'   => 1,
            'show_flags'   => 0,
            'echo'         => 1,
            'hide_current' => 0,
            'raw'          => 0,
        ], $args);

        $currentLang = frontend_locale();
        $languages   = [];

        foreach (pll_get_languages_data()['collection'] as $language) {
            $lng = $language->code;
            $url = get_translated_url($lng);

            $languages[$lng] = [
                'id'             => $language->id,
                'slug'           => $lng,
                'name'           => $language->name,
                'url'            => $url ?: pll_language_home_url($lng), // Chưa có bản dịch thì về trang chủ ngôn ngữ đó
                'flag'           => get_template_directory_uri() . '/html/dist/images/language-' . $lng . '.png',
                'current_lang'   => $lng === $currentLang,
                'no_translation' => !$url,
            ];
        }

        if ($args['raw']) {
            return $languages;
        }

        $html = $languages ? view('bm-lang::switcher', [
            'args'      => $args,
            'current'   => $languages[$currentLang] ?? reset($languages),
            'languages' => $args['hide_current'] || $args['dropdown']
                ? array_diff_key($languages, [$currentLang => true])
                : $languages,
        ])->render() : '';

        if (!$args['echo']) {
            return $html;
        }

        echo $html;
    }
}
