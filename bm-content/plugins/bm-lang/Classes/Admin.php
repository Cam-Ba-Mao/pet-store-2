<?php 
namespace BmContent\Plugins\BmLang\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use BmAdmin\Modules\Post\Models\PostCategoryModel;

class Admin {
    public static function init() {            
        add_filter('admin_menu', [self::class, 'register_admin_menu']);  
        add_filter('bm_admin_modules_list', [self::class, 'bm_admin_modules_list']);  
        // Trang Index Post Page Product thêm cột ngôn ngữ vào bảng
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns'], 11);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 11, 3);
        // Lọc Category theo ngôn ngữ trong trang Tạo mới, chỉnh sửa Post
        add_filter('post_categories_select', [self::class, 'filter_categories_for_post'], 10, 2);
        // Thêm Metabox ngôn ngữ vào trang Tạo mới, chính sửa
        add_action(SCREEN_ID . '_metabox_right', [self::class, 'post_edit_meta_box'], 8, 2);
        // Thêm Field ngôn ngữ phần Danh mục (Thêm priority 99 để luôn nằm dưới cùng)
        add_action(TAXONOMY.'_add_form_fields', [self::class, 'category_add_form_fields'], 99);
        add_action(TAXONOMY.'_edit_form_fields', [self::class, 'category_edit_form_fields'], 99);
        // Thêm validate
        add_filter(TAXONOMY.'_validation_rules', [self::class, 'post_validation_rules']);
        // Thêm sửa xóa bản dịch của Post Post Category Page Product vô các trang tạo mới, chỉnh sửa
        add_action('store_'.TAXONOMY.'_language', [self::class, 'store_post_language'], 10, 2);
        add_action('update_'.TAXONOMY.'_language', [self::class, 'update_post_language'], 10, 2);
        add_action('delete_'.TAXONOMY.'_language', [self::class, 'delete_post_language'], 10, 2);
        // Tạo Link, Link Preview
        add_filter(TAXONOMY . '_preview_url', [self::class, 'handlePreviewUrl']);
        // 🔥 TỰ ĐỘNG ĐĂNG KÝ FILTER PERMALINK THEO TAXONOMY CỦA TRANG ĐANG EDIT
        if (defined('TAXONOMY') && defined('TYPENOW') && TYPENOW === 'edit') {
            // Mảng chứa các taxonomy hợp lệ được phép chạy filter
            $allowed_taxonomies = ['post', 'page', 'product'];

            // Chỉ add_filter nếu TAXONOMY hiện tại nằm trong danh sách cho phép
            if (in_array(TAXONOMY, $allowed_taxonomies)) {
                add_filter(TAXONOMY.'_permalink', [self::class, 'pll_page_permalink'], 11, 2);
            }
        }

        // Đăng ký filter cho phần chọn dữ liệu ở Menu
        add_filter('menu_filter_objects_by_lang', [self::class, 'filter_menu_objects_by_lang'], 10, 3);

        // Đăng ký filter cho phần chọn lọc theo ngôn ngữ ở adminbar
        add_action('bm_admin_bar', [self::class, 'filter_by_language']);

        // tự động tạo ra các ô nhập liệu Tiểu sử theo ngôn ngữ
        add_filter('bm_profile_description_fields', [self::class, 'bm_profile_description_fields'], 10, 2);

        // Render trọn vẹn dòng chọn ngôn ngữ (dạng tr/th/td) trong các form thêm/sửa của Admin
        add_action('bm_language_form_field', [self::class, 'bm_language_form_field'], 10, 2);
        
        // 🔥 TỰ ĐỘNG ĐĂNG KÝ HOOK THEO TAXONOMY HIỆN TẠI
        if (defined('TAXONOMY') && !empty(TAXONOMY)) {
            add_filter('admin_' . TAXONOMY . '_query', [self::class, 'filter_taxonomy_query'], 10, 2);
        }
    }

    /**
     * Can thiệp tự động tạo ra các ô nhập liệu Tiểu sử theo ngôn ngữ nếu plugin được bật
     */
    public static function bm_profile_description_fields($fields, $userId) {
        // Lấy dữ liệu cấu hình ngôn ngữ của plugin
        $languagesData = pll_get_languages_data(true);
        $languages = $languagesData['collection'] ?? [];
        $defaultLang = $languagesData['default_code'] ?? 'vi';

        if (empty($languages) || count($languages) === 0) {
            return $fields; // Trả về cấu trúc mặc định nếu không có ngôn ngữ nào
        }

        $newFields = [];
        foreach ($languages as $lang) {
            // Xác định meta key tương ứng trong DB (description hoặc description_en, description_ja...)
            $metaKey = ($lang->code === $defaultLang) ? 'description' : 'description_' . $lang->code;
            
            // Lấy giá trị hiện tại từ bảng bm_user_meta
            $metaValue = get_user_meta($userId, $metaKey, true);

            $newFields[] = [
                'id'    => 'description_' . $lang->code,
                'name'  => 'description[' . $metaKey . ']',
                'label' => 'Tiểu sử (' . $lang->name . ')' . ($lang->is_default ? ' <span style="color: red;">*</span>' : ''),
                'value' => old('description.' . $metaKey, $metaValue)
            ];
        }

        return $newFields;
    }

    /**
     * Render trọn vẹn dòng chọn ngôn ngữ (dạng tr/th/td) trong các form thêm/sửa của Admin
     */
    public static function bm_language_form_field($currentLang = 'vi', $context = 'create') {
        // Lấy danh sách ngôn ngữ từ plugin
        $languagesData = pll_get_languages_data(true);
        $languages = $languagesData['collection'] ?? [];

        // Nếu không có cấu hình ngôn ngữ nào, dừng không render
        if (empty($languages) || count($languages) === 0) {
            return;
        }

        $currentLang = $currentLang ?: ($languagesData['default_code'] ?? 'vi');
        ?>
        <tr>
            <th scope="row">
                <label for="lang">Ngôn ngữ</label>
            </th>
            <td>
                <select name="lang" id="lang" class="bm-form-control" onchange="if(typeof changeLang === 'function') { changeLang(this.value); }">
                    <?php foreach ($languages as $lang): ?>
                        <option value="<?php echo e($lang->code); ?>" <?php echo $currentLang === $lang->code ? 'selected' : ''; ?>>
                            <?php echo e($lang->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        
        <?php
    }

    public static function bm_admin_modules_list($modules) {
        $modules[] = 'bm-lang';
        return $modules;
    }

    public static function filter_by_language() {
        if (is_admin()) {
            $pllData = pll_get_languages_data(true);
            $languagesCollection = $pllData['collection'] ?? collect();

            $taxonomy = defined('TAXONOMY') ? TAXONOMY : '';
            $typenow = defined('TYPENOW') ? TYPENOW : '';

            // Lấy mã ngôn ngữ hiện tại từ URL (mặc định là 'all')
            // 1. 🔥 XỬ LÝ LƯU VÀ ĐỌC SESSION NGÔN NGỮ
            if (request()->has('lang')) {
                $currentLang = request('lang');
                // Lưu trạng thái vào Session của Laravel
                session(['bm_admin_lang' => $currentLang]);
            } else {
                // Nếu chuyển trang mà URL không có ?lang, lấy từ Session ra dùng (mặc định là 'all')
                $currentLang = session('bm_admin_lang', 'all');
            }
            $selectedLangObj = $languagesCollection->firstWhere('code', $currentLang);

            // =========================================================================
            // 1. BUILD TIÊU ĐỀ NÚT CHÍNH TRÊN ADMIN BAR
            // =========================================================================
            if ($selectedLangObj) {
                // Đang lọc theo 1 ngôn ngữ cụ thể -> Hiện Cờ + Tên ngôn ngữ
                $mainFlagImg = $selectedLangObj->icon ?? ($selectedLangObj->code . '.png');
                $mainFlagUrl = plugin_url('bm-lang/assets/images/flags/') . $mainFlagImg;

                $mainIconHtml = '<img src="' . e($mainFlagUrl) . '" width="16" height="11" alt="' . e($selectedLangObj->name) . '" style="vertical-align: middle;">';
                $mainTitle    = e($selectedLangObj->name);
            } else {
                // Đang chọn "Tất cả ngôn ngữ" -> Hiện Icon ngôn ngữ + Chữ "Hiển thị tất cả ngôn ngữ"
                $mainIconHtml = '<i class="fa-solid fa-language" style="font-size: 14px;"></i>';
                $mainTitle    = 'Hiển thị tất cả ngôn ngữ';
            }

            // 🔥 THÊM CLASS filtered-languages NẾU KHÔNG PHẢI LÀ 'all'
            $liClass = ($currentLang !== 'all') ? ' class="filtered-languages"' : '';

            echo '<li' . $liClass . '>';
            echo '  <a href="' . admin_url($taxonomy, $typenow, '?lang=all') . '" title="Lọc nội dung theo ngôn ngữ">';
            echo        $mainIconHtml;
            echo '      <span class="title">' . $mainTitle . '</span>';
            echo '  </a>';
            echo '  <ul class="dropdown-menu" style="display: none;">';

            // =========================================================================
            // 2. DROPDOWN OPTION: "Hiển thị tất cả ngôn ngữ"
            // (Chỉ hiện trong danh sách khi hiện tại KHÔNG PHẢI là 'all')
            // =========================================================================
            if ($currentLang !== 'all') {
                $allUrl = admin_url($taxonomy, $typenow, '?lang=all');
                echo '  <li>';
                echo '      <a href="' . e($allUrl) . '">';
                echo '          <i class="fa-solid fa-language" style="font-size: 14px;"></i>';
                echo '          <span>Hiển thị tất cả ngôn ngữ</span>';
                echo '      </a>';
                echo '  </li>';
            }

            // =========================================================================
            // 3. DROPDOWN OPTIONS: Các ngôn ngữ (Lọc ẩn ngôn ngữ đang được chọn)
            // =========================================================================
            foreach ($languagesCollection as $langObj) {
                // Nếu ngôn ngữ này đang được chọn trên Toolbar -> Ẩn đi không in ra dropdown
                if ($currentLang === $langObj->code) {
                    continue;
                }

                $flagImageName = $langObj->icon ?? ($langObj->code . '.png');
                $flagIcon = plugin_url('bm-lang/assets/images/flags/') . $flagImageName;
                $langUrl = admin_url($taxonomy, $typenow, '?lang=' . $langObj->code);

                echo '  <li>';
                echo '      <a href="' . e($langUrl) . '">';
                echo '          <img src="' . e($flagIcon) . '" width="16" height="11" alt="' . e($langObj->name) . '" style="vertical-align: middle;">';
                echo '          <span>' . e($langObj->name) . '</span>';
                echo '      </a>';
                echo '  </li>';
            }

            echo '  </ul>';
            echo '</li>';
        }
    }

    /**
     * Lọc Query danh sách Admin động theo TAXONOMY hiện tại
     */
    public static function filter_taxonomy_query($query, $request) {
        // 🔥 Lấy lang từ URL, nếu không có thì lấy từ Session đã lưu, mặc định là 'all'
        $currentLang = $request->input('lang', session('bm_admin_lang', 'all'));

        if ($currentLang !== 'all') {
            // Tự động map tên bảng trong Database dựa trên TAXONOMY
            // Ví dụ: post -> bm_posts, post_category -> bm_post_categories, page -> bm_pages
            $taxonomy = defined('TAXONOMY') ? TAXONOMY : 'post';
            
            // Tạo tên bảng (sử dụng Str::plural của Laravel hoặc tự map đơn giản)
            $tableName = 'bm_' . \Illuminate\Support\Str::plural($taxonomy);

            $query->whereIn("{$tableName}.id", function ($q) use ($currentLang, $taxonomy) {
                $q->select('object_id')
                ->from('bm_translations')
                ->where('object_type', $taxonomy)
                ->where('lang', $currentLang);
            });
        }

        return $query;
    }

    public static function filter_menu_objects_by_lang($items, $lang, $objectType)
    {
        // Lấy danh sách ID tương ứng với ngôn ngữ
        $objectIds = DB::table('bm_translations')
            ->where('object_type', $objectType)
            ->where('lang', $lang)
            ->pluck('object_id');
        // Lọc lại collection truyền từ Core sang
        return $items->whereIn('id', $objectIds);
    }

    public static function register_admin_menu($menus) {
        $optionMenu = array_pop($menus);
        $formMenu = array(
            'title' => 'BM Lang',
            'route' => 'bm-lang',
            'icon'  => 'fa-solid fa-language',
            'menu_order' => 12,
            'children' => array(
                array(
                    'title' => 'Ngôn ngữ',
                    'route' => 'bm-lang',
                ),
                array(
                    'title' => 'Thiết lập',
                    'route' => 'bm-lang/setting',
                ),
                array(
                    'title' => 'Cài đặt',
                    'route' => 'bm-lang/install',
                ),
                array(
                    'title' => 'Translate',
                    'route' => 'bm-lang/translate/edit?lang=vi&file=global',
                ),
                array(
                    'title' => 'Kiểm tra lỗi trùng',
                    'route' => 'bm-lang/check-duplicates',
                ),
            )
        );

        // Chuyển từng phần tử trong children thành object
        $formMenu['children'] = array_map(function ($child) {
            return (object) $child;
        }, $formMenu['children']);

        // Ép toàn bộ $formMenu thành object
        $formMenu = (object) $formMenu;

        // dd($menus, $optionMenu);
        
        $menus = array_merge($menus, array('form' => $formMenu, 'options' => $optionMenu));
        // ✅ Chuyển thành array thường để sort
        $menus = array_values($menus);

        // ✅ Sắp xếp lại theo menu_order nếu có
        usort($menus, function ($a, $b) {
            return ($a->menu_order ?? 999) <=> ($b->menu_order ?? 999);
        });

        return $menus;
    }

    public static function manage_columns($columns)
    {
        $new = [];
        $screen = SCREEN_ID;

        foreach ($columns as $key => $label) {

            /**
             * POST LIST → thêm lang TRƯỚC cột date
             */
            if ($screen === 'post' && $key === 'date') {
                $new['lang'] = __('bm-lang::global.Ngôn ngữ');
            }

            if ($screen === 'product' && $key === 'date') {
                $new['lang'] = __('bm-lang::global.Ngôn ngữ');
            }

            if ($screen === 'page' && $key === 'date') {
                $new['lang'] = __('bm-lang::global.Ngôn ngữ');
            }

            // thêm cột hiện tại
            $new[$key] = $label;

            /**
             * CATEGORY LIST → thêm lang SAU cột count
             */
            if ($screen === 'post_category' && $key === 'count') {
                $new['lang'] = __('bm-lang::global.Ngôn ngữ');
            }

            if ($screen === 'post_tag' && $key === 'count') {
                $new['lang'] = __('bm-lang::global.Ngôn ngữ');
            }

            if ($screen === 'product_category' && $key === 'count') {
                $new['lang'] = __('bm-lang::global.Ngôn ngữ');
            }

            if ($screen === 'product_attributes' && $key === 'value') {
                $new['lang'] = __('bm-lang::global.Ngôn ngữ');
            }
        }

        return $new;
    }

    public static function manage_custom_column($column, $object_id, $object) {
        switch ($column) {
            case 'lang':
                // 1. Lấy thông tin dịch của bài viết hiện tại
                $currentTrans = get_translation($object->id, TAXONOMY);
                $currentLang = $currentTrans->lang ?? 'vi';

                if ($currentTrans && !empty($currentTrans->translation_group)) {
                    // Lấy tất cả bản dịch cùng nhóm
                    $translations = \Illuminate\Support\Facades\DB::table('bm_translations')
                        ->where('translation_group', $currentTrans->translation_group)
                        ->where('object_type', TAXONOMY)
                        ->get();
                } else {
                    $translations = collect();
                }

                // 2. Tận dụng hàm Cache để lấy toàn bộ danh sách ngôn ngữ
                $pllData = pll_get_languages_data(true);
                $languagesCollection = $pllData['collection'] ?? collect();

                // Lấy ảnh cờ của bài viết hiện tại
                $currentLangObj = $languagesCollection->firstWhere('code', $currentLang);
                $flagImageName = $currentLangObj->icon ?? ($currentLang . '.png');
                $flagIcon = plugin_url('bm-lang/assets/images/flags/') . $flagImageName;

                // Tách TAXONOMY để build URL
                $taxonomyParts = explode('_', TAXONOMY);
                $module = $taxonomyParts[0];
                $subModule = $taxonomyParts[1] ?? null;
                $routeType = $subModule ? TAXONOMY : $module;

                // URL chỉnh sửa của CHÍNH bài viết hiện tại
                $editUrl = admin_url($routeType, 'edit', $object_id);

                // =========================================================================
                // 🔁 XỬ LÝ ĐỘNG: Tạo danh sách Icon cho tất cả ngôn ngữ khác
                // =========================================================================
                $actionIconsHtml = '';

                // Lọc ra các ngôn ngữ KHÁC với ngôn ngữ hiện tại của bài viết
                $otherLanguages = $languagesCollection->where('code', '!=', $currentLang);

                foreach ($otherLanguages as $langObj) {
                    $targetLang = $langObj->code;
                    $targetFlagImg = $langObj->icon ?? ($targetLang . '.png');
                    $targetFlagUrl = plugin_url('bm-lang/assets/images/flags/') . $targetFlagImg;

                    // Kiểm tra xem ngôn ngữ này ĐÃ CÓ bản dịch chưa
                    $hasTranslation = $translations->firstWhere('lang', $targetLang);

                    if ($hasTranslation) {
                        // Nếu ĐÃ CÓ bản dịch -> Hiện icon Sửa (Bút chì) đi kèm cờ nhỏ mờ phía sau hoặc chỉ cần nút sửa kèm title ngọt ngào
                        $linkUrl = admin_url($routeType, 'edit', $hasTranslation->object_id);
                        $actionIconsHtml .= '<a href="' . $linkUrl . '" tooltip="Chỉnh sửa bản dịch (' . e($langObj->name) . ')" style="margin-right: 5px;">'
                            . '<i class="fa-regular fa-pen-to-square fa-lg" style="color:#0073aa;"></i>'
                            . '</a>';
                    } else {
                        // Nếu CHƯA CÓ bản dịch -> Hiện icon Thêm (Dấu cộng) kèm theo query truyền thuộc tính sang trang tạo mới (nếu hệ thống của bạn có hỗ trợ truyền ?lang=en&translation_group=...)
                        // Ở đây tạm giữ logic của bạn là dẫn về $editUrl hoặc URL tạo mới tùy cấu trúc hệ thống.
                        $groupId = $currentTrans->translation_group ?? $object_id;
                        // Kiểm tra nếu routeType là category hoặc tag (hoặc các taxonomy tương tự)
                        if (in_array(TAXONOMY, ['post_category', 'post_tag'])) {
                            // Điều hướng về trang danh sách (index) kèm query param để load đúng form ngôn ngữ
                            $createUrl = admin_url($routeType) . '?new_lang=' . $targetLang . '&translation_group=' . $groupId;
                        } else {
                            // Với Post/Page thông thường thì giữ nguyên route 'create'
                            $createUrl = admin_url($routeType, 'create') . '?new_lang=' . $targetLang . '&translation_group=' . $groupId;
                        }
                        $actionIconsHtml .= '<a href="' . $createUrl . '" tooltip="Thêm bản dịch (' . e($langObj->name) . ')" style="margin-right: 5px;">'
                            . '<i class="fa-solid fa-plus fa-lg" style="color:#0073aa;"></i>' // Màu xám nhẹ cho biết chưa có bản dịch
                            . '</a>';
                    }
                }
                // =========================================================================

                // Hiển thị ra màn hình Admin cột ngôn ngữ
                echo '<div class="lang-column">'
                    . '<a href="' . $editUrl . '" tooltip="Ngôn ngữ hiện tại: ' . e($currentLang) . '">'
                    . '<img src="' . $flagIcon . '" width="16" height="11" alt="' . e($currentLang) . '">'
                    . '</a>'
                    . '<span style="color: #ccc;">|</span>' // Vạch ngăn cách giữa ngôn ngữ hiện tại và các bản dịch dịch
                    . '<div class="translation-actions">'
                    . $actionIconsHtml
                    . '</div>'
                    . '</div>';
                break;                
        }
    }

    public static function filter_categories_for_post($categories, $objectId = null)
    {
        $currentLang = 'vi';

        // Nếu có truyền $objectId -> Đang ở trang Edit
        if (!empty($objectId)) {
            $translation = get_translation($objectId, TAXONOMY);
            $currentLang = $translation->lang ?? 'vi';
        } 
        // Nếu không có $objectId nhưng trên URL có new_lang -> Đang ở trang Create bản dịch
        elseif (request()->has('new_lang')) {
            $currentLang = request('new_lang');
        } else {
            $currentLang = admin_locale() ?? 'vi';
        }

        // Lấy ID danh mục theo ngôn ngữ
        $categoryIds = DB::table('bm_translations')
            ->where('object_type', 'post_category')
            ->where('lang', $currentLang)
            ->pluck('object_id');

        if ($categoryIds->isEmpty()) {
            return collect(); 
        }

        return PostCategoryModel::whereIn('id', $categoryIds)->get();
    }

    public static function post_edit_meta_box($object, $allObjects) {
        // Kiểm tra xem $object có phải là object và có thuộc tính id không, nếu không thì để null hoặc 0
        $objectId = (is_object($object) && isset($object->id)) ? $object->id : 0;

        echo view('bm-lang::metaboxs._metabox-lang', [
            'objectId'   => $objectId,
            'allObjects' => $allObjects,
        ]);
    }

    public static function category_edit_form_fields($object)
    {
        $objectId = $object->id;

        if (empty($table = get_table_by_taxonomy(TAXONOMY))) {
            return;
        }

        // Lấy tất cả danh mục đóng vai trò là $allObjects giống như $allPosts bên Post
        $allObjects = DB::table($table)->orderBy('title')->get();

        // Gọi đến file view edit dành riêng cho Category nhưng có cấu trúc hiển thị giống Post
        echo view('bm-lang::form._field-edit', [
            'objectId' => $objectId,
            'allObjects' => $allObjects,
        ]);
    }

    public static function category_add_form_fields() {
        if (empty($table = get_table_by_taxonomy(TAXONOMY))) {
            return;
        }

        // Lấy tất cả danh mục hiện có để làm danh sách liên kết bản dịch
        $allObjects = DB::table($table)->orderBy('title')->get();

        echo view('bm-lang::form._field-add', [
            'allObjects' => $allObjects,
        ]);
    }

    public static function post_validation_rules($rules) {
        $rules['lang'] = 'required|string|max:5';
        $rules['translation_group'] = 'nullable|integer';
        // 💡 THÊM DÒNG NÀY: Cho phép nhận mảng các bài dịch liên kết từ giao diện
        $rules['translations'] = 'nullable|array'; 
        $rules['translations.*'] = 'nullable|integer';

        return $rules;
    }

    public static function store_post_language($object, $validated) {
        create_language_object_type(
            $object->id,
            TAXONOMY,
            $validated['lang'],
            $validated['translation_group'] ?? null
        );
    }

    public static function update_post_language($object, $validated)
    {
        update_language_object_type(
            $object->id,
            TAXONOMY,
            $validated['lang'],
            $validated['translation_group'] ?? null
        );
    }

    public static function delete_post_language($objectId, $objectType)
    {
        delete_language_object_type($objectId, $objectType);
    }

    /**
     * Hook can thiệp URL preview chạy trong Admin (Bên phía Plugin Lang)
     */
    public static function handlePreviewUrl($defaultSlug, $post)
    {
        // 1. Khởi tạo giá trị fallback mặc định. 
        // Nếu không rơi vào các case bên dưới, hệ thống vẫn trả về slug cũ thay vì crash code.
        $fullUrl = $defaultSlug; 

        // 2. Lấy bản dịch thực tế từ DB thông qua hàm của plugin
        $translation = get_translation($post->id, TAXONOMY);
        $lang = $translation->lang ?? 'vi';

        // 3. Phân nhánh xử lý dựa trên TAXONOMY hiện tại
        // Case 1: Đối với Bài viết (post), Trang tĩnh (page) hoặc các Custom Post Type sau này
        if (TAXONOMY === 'post' || TAXONOMY === 'page') {
            $fullUrl = get_permalink($post, TAXONOMY, $lang);
        }

        // Case 2: Đối với Chuyên mục bài viết
        if (TAXONOMY === 'post_category') {
            $fullUrl = get_category_link($post, $lang);
        }

        // Case 2: Đối với Thẻ bài viết
        if (TAXONOMY === 'post_tag') {
            $fullUrl = get_tag_link($post, $lang);
        }

        return $fullUrl;
    }

    public static function pll_page_permalink($url, $object) {
        if (empty($url) || !is_object($object)) {
            return $url;
        }

        // 1. Xác định object_type (taxonomy)
        $taxonomy = (defined('TAXONOMY') && !empty(TAXONOMY)) ? TAXONOMY : null;
        
        if (!$taxonomy) {
            $className = strtolower(class_basename($object));
            $taxonomy = str_replace('model', '', $className); 
        }

        if (!$taxonomy) {
            return $url;
        }

        // 2. Lấy ngôn ngữ lưu trong DB của đối tượng
        $tr = get_translation($object->id, $taxonomy); 
        $lang = $tr->lang ?? 'vi'; 

        // 3. Phân tích URL truyền vào để lấy lại path đầy đủ sau domain
        $baseUrl = rtrim(url('/'), '/');
        $fullPath = str_replace($baseUrl, '', $url);
        $cleanPath = trim($fullPath, '/');

        // 🔥 SỬA LỖI LẶP: Bóc sạch mã ngôn ngữ cũ nếu có
        if (preg_match('/^([a-z]{2})\/(.*)/', $cleanPath, $matches)) {
            $cleanPath = trim($matches[2], '/');
        }

        // 4. Kiểm tra trường hợp đặc biệt: Home Page đa ngôn ngữ
        if ($taxonomy === 'page') {
            $homeId = get_option('page_on_front');
            $homeTrans = get_translation($homeId, 'page');
            $isHomePage = $tr && $homeTrans && ($tr->translation_group == $homeTrans->translation_group);
            if ($isHomePage) {
                $cleanPath = ''; // Trang chủ thì không cần slug
            }
        }

        // 5. 🔥 ĐỒNG BỘ: Gọi hàm helper dùng chung để tự động tính toán prefix chuẩn xác
        if (function_exists('bm_apply_lang_prefix')) {
            $finalPath = bm_apply_lang_prefix($cleanPath, $lang);
            $url = empty($finalPath) ? url('/') : url('/' . ltrim($finalPath, '/'));
        } else {
            if ($lang !== 'vi') {
                $url = $cleanPath ? "$baseUrl/$lang/$cleanPath/" : "$baseUrl/$lang/";
            } else {
                $url = $cleanPath ? "$baseUrl/$cleanPath/" : "$baseUrl/";
            }
        }

        return $url;
    }
}