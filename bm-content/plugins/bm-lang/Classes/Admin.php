<?php
namespace BmContent\Plugins\BmLang\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use BmAdmin\Modules\Post\Models\PostCategoryModel;

class Admin
{
    /** Cột ngôn ngữ đứng trước/sau cột nào trong từng danh sách */
    const COLUMN_BEFORE = ['post' => 'date', 'page' => 'date', 'product' => 'date'];
    const COLUMN_AFTER  = [
        'post_category'      => 'count',
        'post_tag'           => 'count',
        'product_category'   => 'count',
        'product_attributes' => 'value',
    ];

    public static function init()
    {
        add_filter('admin_menu', [self::class, 'register_admin_menu']);
        add_filter('bm_admin_modules_list', [self::class, 'bm_admin_modules_list']);
        add_action('bm_admin_bar', [self::class, 'admin_bar']);
        add_filter('bm_profile_description_fields', [self::class, 'bm_profile_description_fields'], 10, 2);
        add_filter('menu_filter_objects_by_lang', [self::class, 'filter_menu_objects_by_lang'], 10, 3);
        add_filter('post_categories_select', [self::class, 'filter_categories_for_post'], 10, 2);

        // Các hook còn lại chỉ dành cho loại nội dung có bản dịch
        if (!isset(Translations::TABLES[TAXONOMY])) {
            return;
        }

        // Danh sách
        add_filter('manage_' . SCREEN_ID . '_posts_columns', [self::class, 'manage_columns'], 11);
        add_action('manage_' . SCREEN_ID . '_posts_custom_column', [self::class, 'manage_custom_column'], 11, 3);
        add_filter('admin_' . TAXONOMY . '_query', [self::class, 'filter_taxonomy_query'], 10, 2);
        add_filter(TAXONOMY . '_preview_url', [self::class, 'preview_url'], 10, 2);

        // Form thêm/sửa (99: luôn nằm dưới cùng)
        add_action(SCREEN_ID . '_metabox_right', [self::class, 'post_edit_meta_box'], 8, 2);
        add_action(TAXONOMY . '_add_form_fields', [self::class, 'category_add_form_fields'], 99);
        add_action(TAXONOMY . '_edit_form_fields', [self::class, 'category_edit_form_fields'], 99);

        // Lưu
        add_filter(TAXONOMY . '_validation_rules', [self::class, 'validation_rules']);
        add_action('store_' . TAXONOMY . '_language', [self::class, 'save_language'], 10, 2);
        add_action('update_' . TAXONOMY . '_language', [self::class, 'save_language'], 10, 2);
        add_action('delete_' . TAXONOMY . '_language', [self::class, 'delete_language']);

        if (TYPENOW === 'edit' && isset(self::COLUMN_BEFORE[TAXONOMY])) {
            add_filter(TAXONOMY . '_permalink', [self::class, 'permalink'], 11, 2);
        }
    }

    /* ---------------------------------------------------------------------
     *  Menu, thanh admin, phân quyền, hồ sơ
     * ------------------------------------------------------------------ */

    public static function register_admin_menu($menus)
    {
        $menus[] = (object) [
            'title'      => 'BM Lang',
            'route'      => 'bm-lang',
            'icon'       => 'fa-solid fa-language',
            'menu_order' => 12,
            'children'   => [
                (object) ['title' => 'Ngôn ngữ', 'route' => 'bm-lang'],
                (object) ['title' => 'Thiết lập', 'route' => 'bm-lang/setting'],
                (object) ['title' => 'Cài đặt', 'route' => 'bm-lang/install'],
                (object) ['title' => 'Translate', 'route' => 'bm-lang/translate/edit?lang=vi&file=global'],
                (object) ['title' => 'Kiểm tra lỗi trùng', 'route' => 'bm-lang/check-duplicates'],
            ],
        ];

        $menus = array_values($menus);
        usort($menus, fn ($a, $b) => ($a->menu_order ?? 999) <=> ($b->menu_order ?? 999));

        return $menus;
    }

    public static function bm_admin_modules_list($modules)
    {
        $modules[] = 'bm-lang';
        return $modules;
    }

    /** Bộ lọc ngôn ngữ trên thanh admin */
    public static function admin_bar()
    {
        $languages = pll_get_languages_data(true)['collection'];

        // Trang dịch cũng có ?lang nhưng để chọn file, không phải để lọc nội dung
        if (request()->has('lang') && !request()->is('bm-admin/bm-lang/translate/*')) {
            session(['bm_admin_lang' => request('lang')]);
        }

        echo view('bm-lang::admin-bar', [
            'languages' => $languages,
            'selected'  => $languages->firstWhere('code', session('bm_admin_lang', 'all')),
            // Trang sửa cần ID nên lọc xong thì về danh sách
            'baseUrl'   => admin_url(TAXONOMY, TYPENOW === 'edit' ? '' : TYPENOW),
        ]);
    }

    /** Mỗi ngôn ngữ 1 ô Tiểu sử: description (mặc định), description_en, description_ja... */
    public static function bm_profile_description_fields($fields, $userId)
    {
        $languages = pll_get_languages_data(true)['collection'];

        if ($languages->isEmpty()) {
            return $fields;
        }

        return $languages->map(function ($lang) use ($userId) {
            $metaKey = $lang->code === pll_default_language() ? 'description' : 'description_' . $lang->code;

            return [
                'id'    => 'description_' . $lang->code,
                'name'  => 'description[' . $metaKey . ']',
                'label' => 'Tiểu sử (' . $lang->name . ')' . ($lang->is_default ? ' <span style="color: red;">*</span>' : ''),
                'value' => old('description.' . $metaKey, get_user_meta($userId, $metaKey, true)),
            ];
        })->all();
    }

    /* ---------------------------------------------------------------------
     *  Danh sách
     * ------------------------------------------------------------------ */

    /** Lọc danh sách theo ngôn ngữ đang chọn trên thanh admin */
    public static function filter_taxonomy_query($query, $request)
    {
        $lang = $request->input('lang', session('bm_admin_lang', 'all'));

        if ($lang === 'all') {
            return $query;
        }

        return $query->whereIn(
            Translations::TABLES[TAXONOMY] . '.id',
            Translations::query(TAXONOMY)->where('lang', $lang)->select('object_id')
        );
    }

    public static function manage_columns($columns)
    {
        $lang = ['lang' => __('bm-lang::global.Ngôn ngữ')];
        $new  = [];

        foreach ($columns as $key => $label) {
            if ($key === (self::COLUMN_BEFORE[SCREEN_ID] ?? null)) {
                $new += $lang;
            }

            $new[$key] = $label;

            if ($key === (self::COLUMN_AFTER[SCREEN_ID] ?? null)) {
                $new += $lang;
            }
        }

        return $new;
    }

    public static function manage_custom_column($column, $object_id, $object)
    {
        if ($column !== 'lang') {
            return;
        }

        $map         = Translations::map(TAXONOMY);
        $translation = $map['objects'][$object->id] ?? null;

        echo view('bm-lang::column', [
            'type'         => TAXONOMY,
            'objectId'     => $object_id,
            'languages'    => pll_get_languages_data(true)['collection'],
            'currentLang'  => $translation->lang ?? pll_default_language(),
            'group'        => $translation->translation_group ?? null,
            'translations' => $translation ? $map['groups'][$translation->translation_group] : [],
            // Danh mục, thẻ, thuộc tính: form thêm nằm ngay ở trang danh sách
            'createAction' => isset(self::COLUMN_AFTER[TAXONOMY]) ? '' : 'create',
        ]);
    }

    /** Link xem thử theo ngôn ngữ của nội dung */
    public static function preview_url($url, $object)
    {
        $lang = Translations::map(TAXONOMY)['objects'][$object->id]->lang ?? pll_default_language();

        return match (TAXONOMY) {
            'post', 'page'  => get_permalink($object, TAXONOMY, $lang),
            'post_category' => get_category_link($object, $lang),
            'post_tag'      => get_tag_link($object, $lang),
            default         => $url,
        };
    }

    public static function filter_menu_objects_by_lang($items, $lang, $objectType)
    {
        return $items->whereIn('id', Translations::query($objectType)->where('lang', $lang)->pluck('object_id'));
    }

    /* ---------------------------------------------------------------------
     *  Form thêm/sửa
     * ------------------------------------------------------------------ */

    public static function post_edit_meta_box($object, $allObjects)
    {
        echo view('bm-lang::metaboxs._metabox-lang', self::form_data($object->id ?? 0, $allObjects));
    }

    public static function category_add_form_fields()
    {
        echo view('bm-lang::form._field-add', self::form_data(0));
    }

    public static function category_edit_form_fields($object)
    {
        echo view('bm-lang::form._field-edit', self::form_data($object->id));
    }

    /** Dữ liệu chung cho các form chọn ngôn ngữ và bản dịch */
    private static function form_data(int $objectId, $allObjects = null): array
    {
        $map         = Translations::map(TAXONOMY);
        $default     = pll_default_language();
        $translation = $map['objects'][$objectId] ?? null;
        $group       = $translation->translation_group ?? request('translation_group');

        $allObjects ??= DB::table(Translations::TABLES[TAXONOMY])->orderBy('title')->get(['id', 'title']);

        return [
            'type'        => TAXONOMY,
            'languages'   => pll_get_languages_data(true)['collection'],
            'currentLang' => $translation->lang ?? ($objectId ? $default : old('lang', request('new_lang', $default))),
            'linked'      => $map['groups'][$group] ?? [],
            // Nội dung có thể chọn làm bản dịch, chia theo ngôn ngữ
            'options'     => collect($allObjects)
                ->where('id', '!=', $objectId)
                ->groupBy(fn ($item) => $map['objects'][$item->id]->lang ?? $default),
        ];
    }

    /** Danh mục cùng ngôn ngữ với bài viết đang tạo/sửa */
    public static function filter_categories_for_post($categories, $objectId = null)
    {
        $lang = $objectId
            ? (get_translation($objectId, TAXONOMY)->lang ?? pll_default_language())
            : request('new_lang', admin_locale() ?? pll_default_language());

        return PostCategoryModel::whereIn(
            'id',
            Translations::query('post_category')->where('lang', $lang)->select('object_id')
        )->get();
    }

    /** Đường dẫn hiển thị ở trang sửa, theo ngôn ngữ của nội dung */
    public static function permalink($url, $object)
    {
        if (empty($url) || !is_object($object)) {
            return $url;
        }

        $lang  = get_translation($object->id, TAXONOMY)->lang ?? pll_default_language();
        $codes = pll_get_languages_data(true)['collection']->pluck('code')->implode('|');
        $path  = trim(str_replace(rtrim(url('/'), '/'), '', $url), '/');
        $path  = preg_replace('#^(' . $codes . ')(/|$)#', '', $path); // Bỏ mã ngôn ngữ cũ nếu có

        // Trang chủ và các bản dịch của nó không có slug
        if (TAXONOMY === 'page' && in_array($object->id, Translations::siblings('page', (int) get_option('page_on_front')))) {
            $path = '';
        }

        return url(bm_apply_lang_prefix($path, $lang) ?: '/');
    }

    /* ---------------------------------------------------------------------
     *  Lưu
     * ------------------------------------------------------------------ */

    public static function validation_rules($rules)
    {
        return array_merge($rules, [
            'lang'              => 'required|string|max:5',
            'translation_group' => 'nullable|integer',
            'translations'      => 'nullable|array',
            'translations.*'    => 'nullable|integer',
        ]);
    }

    /** $validated có thể là mảng hoặc Request (form sản phẩm không có ô ngôn ngữ) */
    public static function save_language($object, $validated)
    {
        update_language_object_type(
            $object->id,
            TAXONOMY,
            $validated['lang'] ?? null,
            $validated['translation_group'] ?? null
        );
    }

    public static function delete_language($objectId)
    {
        Translations::delete(TAXONOMY, $objectId);
    }
}
