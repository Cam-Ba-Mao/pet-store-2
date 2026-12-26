<?php 
namespace BmContent\Plugins\BmCustomFields\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;

class Admin {
    // Loại nội dung gắn được nhóm trường. Trang thì chọn theo template, loại khác thì áp dụng cho mọi mục.
    const OBJECTS = [
        'page'             => 'Trang',
        'post'             => 'Bài viết (tất cả)',
        'post_category'    => 'Danh mục bài viết (tất cả)',
        'post_tag'         => 'Thẻ bài viết (tất cả)',
        'product'          => 'Sản phẩm (tất cả)',
        'product_category' => 'Danh mục sản phẩm (tất cả)',
    ];

    // Hook lúc lưu của từng loại
    const SAVE_HOOKS = [
        'page'             => 'save_post',
        'post'             => 'save_post',
        'post_category'    => 'save_category',
        'post_tag'         => 'save_tag',
        'product'          => 'save_product',
        'product_category' => 'save_product_category',
    ];

    public static function init() {            
        add_filter('admin_menu', [self::class, 'register_admin_menu']);   
        // Sản phẩm và danh mục sản phẩm có hook riêng, vì các plugin khác (SEO, HFCM...) nghe hook chung để xử lý trang và bài viết.
        if (isset(self::OBJECTS[TAXONOMY])) {
            if (str_contains(TAXONOMY, '_')) { // danh mục, thẻ
                add_action(TAXONOMY . '_add_form_fields', [self::class, 'addMetaField']);
                add_action(TAXONOMY . '_edit_form_fields', [self::class, 'addMetaRow']);
            } else {
                add_action(TAXONOMY === 'product' ? 'product_form_metabox' : SCREEN_ID . '_metabox_left', [self::class, 'addMetaField']);
            }
            add_action(self::SAVE_HOOKS[TAXONOMY], [self::class, 'saveData']);
        }
        add_filter('acf_field_select_options', [self::class, 'filter_options_by_language'], 10, 3);
        add_filter('bm_admin_modules_list', [self::class, 'admin_modules_list']);  
    }

    public static function admin_modules_list($modules) {
        $modules[] = 'bm-custom-fields';
        return $modules;
    }

    public static function register_admin_menu($menus) {
        $optionMenu = array_pop($menus);

        // 1. Tạo cụm menu con mặc định ban đầu của ACF
        $acfChildren = [
            [
                'title' => 'Field Groups',
                'route' => 'bm-custom-fields', // Hoặc slug quản lý danh sách field của bạn
            ]
        ];

        // 2. 🌟 Quét DB để lấy các Option Page đang Active và đẩy làm menu con của ACF
        try {
            $optionPages = \Illuminate\Support\Facades\DB::table('bm_cf_groups')
                ->where('field_type', 'like', 'option_page/%')
                ->where('status', 1)
                ->select('id', 'title', 'field_type')
                ->get();

            foreach ($optionPages as $page) {
                // Tách lấy slug (Ví dụ: option_page/general_settings -> general_settings)
                $slug = str_replace('option_page/', '', $page->field_type);
                
                $acfChildren[] = [
                    'title'      => $page->title,
                    'route'      => 'bm-custom-fields/options/' . $slug, // Route dẫn tới trang nhập liệu Option Page
                    'is_option'  => true,                  // Cờ đánh dấu để Controller dễ nhận biết (nếu cần)
                    'option_slug'=> $slug
                ];
            }
        } catch (\Exception $e) {
            // Tránh lỗi khi chạy migration hệ thống mà chưa có bảng bm_cf_groups
        }

        // 3. Build mảng ACF Menu hoàn chỉnh
        $acfMenu = array(
            'title' => 'BM ACF',
            'route' => 'bm-custom-fields',
            'icon'  => 'fa-solid fa-table-columns',
            'menu_order' => 11,
            'is_plugin' => true,
            'plugin_key' => 'acf',
            'children' => $acfChildren
        );

        // Chuyển từng phần tử trong children thành object (bao gồm cả các option page mới push vào)
        $acfMenu['children'] = array_map(function ($child) {
            return (object) $child;
        }, $acfMenu['children']);

        // Ép toàn bộ $acfMenu thành object
        $acfMenu = (object) $acfMenu;

        // Gộp menu ACF vào danh sách     
        $menus = array_merge($menus, ['acf' => $acfMenu, 'options' => $optionMenu]);

        // ✅ Chuyển thành array thường để sort
        $menus = array_values($menus);

        // ✅ Sắp xếp lại theo menu_order nếu có
        usort($menus, function ($a, $b) {
            return ($a->menu_order ?? 999) <=> ($b->menu_order ?? 999);
        });

        return $menus;
    }

    /**
     * Nhóm trường đang bật của một template
     */
    public static function activeGroup($template)
    {
        return DB::table('bm_cf_groups')
            ->where('field_type', $template)
            ->where('status', 1)
            ->orderBy('id')
            ->first();
    }

    public static function addMetaField()
    {
        $template = TAXONOMY === 'page'
            ? DB::table('bm_pages')->where('id', PAGE_ID ?: 0)->value('template')
            : TAXONOMY;
        $group = $template ? self::activeGroup($template) : null;
        $fields = $group ? Fields::decode($group->fields) : [];
        if (!$fields) return;

        // Slug của template làm key cha (Ví dụ: "page-templates/about" -> "about")
        $slug = basename($group->field_type);

        $values = PAGE_ID ? Fields::decode(DB::table('bm_cf_data')
            ->where('object_id', PAGE_ID)
            ->where('object_type', TAXONOMY)
            ->value('field_data')) : [];

        // Lưu bị báo lỗi thì hiện lại những gì vừa nhập
        if (is_array($old = old("fields.$slug"))) {
            $values = Fields::collect($fields, $old, $values);
        }

        echo view('bm-custom-fields::admin.metabox', compact('group', 'fields', 'values', 'slug'))->render();
    }

    /**
     * Form sửa danh mục, thẻ là một bảng nên khung trường phải nằm trong một hàng
     */
    public static function addMetaRow()
    {
        echo '<tr class="acf-row"><td colspan="2">';
        self::addMetaField();
        echo '</td></tr>';
    }

    /**
     * Lưu dữ liệu của nhóm trường có trong form. Không có nhóm nào thì không đụng tới dữ liệu cũ.
     * Đổi template thì dữ liệu của template trước vẫn được giữ.
     */
    public static function saveData($id)
    {
        $group = DB::table('bm_cf_groups')->where('id', (int) request('acf_group'))->where('status', 1)->first();
        if (!$group || $group->field_type !== TAXONOMY && !(TAXONOMY === 'page' && str_contains($group->field_type, '/'))) return;

        self::store(
            ['object_id' => $id, 'object_type' => TAXONOMY],
            Fields::decode($group->fields),
            request('fields.' . basename($group->field_type))
        );
    }

    /**
     * Ghi dữ liệu các trường vào bm_cf_data. Xóa trắng hết thì xóa luôn dòng dữ liệu
     */
    public static function store(array $where, array $fields, $input)
    {
        $row = DB::table('bm_cf_data')->where($where)->first();
        $data = Fields::collect($fields, $input, Fields::decode($row->field_data ?? null));

        // Có giá trị mặc định thì vẫn phải lưu, nếu không lần sau mở ra giá trị mặc định lại hiện lên
        if (!Fields::hasData($data) && !array_column($fields, 'default')) {
            DB::table('bm_cf_data')->where($where)->delete();
            return;
        }

        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        if (!$row) {
            DB::table('bm_cf_data')->insert($where + ['object_id' => 0, 'field_data' => $json, 'created_at' => now(), 'updated_at' => now()]);
        } elseif ($row->field_data !== $json) {
            DB::table('bm_cf_data')->where('id', $row->id)->update(['field_data' => $json, 'updated_at' => now()]);
        }
    }

    /**
     * Chỉ giữ mục cùng ngôn ngữ với nội dung đang sửa. Mục chưa gắn ngôn ngữ thì hiện ở mọi ngôn ngữ.
     */
    public static function filter_options_by_language($items, $postType, $objectId)
    {
        if (!$objectId || !function_exists('pll_get_languages_data')) {
            return $items;
        }

        $lang = DB::table('bm_translations')
            ->where('object_id', $objectId)
            ->where('object_type', TAXONOMY)
            ->value('lang') ?? pll_get_languages_data()['default_code'];

        $otherLang = DB::table('bm_translations')
            ->where('object_type', $postType)
            ->where('lang', '!=', $lang)
            ->pluck('object_id')
            ->flip();

        return array_filter($items, fn ($item) => !$otherLang->has($item->id));
    }
}
