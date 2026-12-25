<?php 
namespace BmContent\Plugins\BmCustomFields\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class Admin {
    public static function init() {            
        add_filter('admin_menu', [self::class, 'register_admin_menu']);   
        // Nhóm trường gắn theo template của trang. Bài viết cũng gọi hai hook này,
        // nếu không chặn thì bài viết trùng ID với trang sẽ hiện và lưu nhầm trường.
        if (PAGENOW === 'page') {
            add_action(SCREEN_ID . '_metabox_left', [self::class, 'addMetaField']);
            add_action("save_post", [self::class, 'saveData']);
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

    public static function addMetaField() {
        $pageID = defined('PAGE_ID') ? PAGE_ID : 0; // ID của Page đang sửa
        $type   = defined('PAGENOW') ? PAGENOW : 'page'; // 'page', 'post', v.v.

        if (!$pageID) return;

        // 🌟 LẤY NGÔN NGỮ HIỆN TẠI QUA FILTER (An toàn nếu không cài Polylang)
        $currentLang = apply_filters('acf_get_current_post_language', 'vi', $pageID, $type);

        // 1. Lấy thông tin page để kiểm tra template hiện tại đang dùng là gì
        $page = DB::table('bm_pages')->where('id', $pageID)->first();
        if (!$page) return;

        // 2. Lấy cấu hình dựa trên template của page
        $groupRow = DB::table('bm_cf_groups')
            ->where('field_type', $page->template)
            ->where('status', 1) 
            ->first();

        // Nếu cấu hình bị Deactivate và template này chưa được thiết lập bất kỳ Field nào thì dừng
        if (!$groupRow || empty($groupRow->fields)) return;

        // 3. Decode chuỗi JSON fields đã cấu hình từ Admin
        $fieldsConfig = json_decode($groupRow->fields, true);
        if (empty($fieldsConfig)) return;

        // 4. Lấy dữ liệu đã nhập trước đó của Page này
        $dataRow = DB::table('bm_cf_data')
            ->where('object_id', $pageID)
            ->where('object_type', $type)
            ->first();

        // 🔄 ĐỔI SANG JSON: Giải mã chuỗi JSON an toàn
        $savedValues = [];
        if ($dataRow && !empty($dataRow->field_data)) {
            $decoded = json_decode($dataRow->field_data, true);
            // Nếu là JSON hợp lệ thì lấy, nếu không hợp lệ (có thể do data cũ đang là serialize) thì trả về [] tránh sập trang
            $savedValues = is_array($decoded) ? $decoded : [];
        }

        // Lấy slug của template làm key cha (Ví dụ: "page-templates/about" -> "about")
        // Nếu field_type lưu dạng slug đơn giản thì dùng trực tiếp $groupRow->field_type
        $templateSlug = basename($groupRow->field_type); 

        // 4. Render Layout bọc ngoài cụm MetaBox
        // 1. KIỂM TRA TRƯỚC: Cấu hình này có sử dụng Tab nào không?
        $hasTab = false;
        foreach ($fieldsConfig as $field) {
            if (($field['type'] ?? '') === 'tab') {
                $hasTab = true;
                // Nếu placement được cấu hình là 'left', thêm class 'is-vertical'
                $tabClass = (isset($field['placement']) && $field['placement'] === 'left') ? 'is-vertical' : '';
                break;
            }
        }

        // Mảng định nghĩa các field đặc biệt KHÔNG được bọc bởi bm-field-container
        $specialFields = ['tab', 'repeater'];

        // 2. Render Layout bọc ngoài cụm MetaBox (ĐÃ CẬP NHẬT HEADER)
        echo '<div class="metabox acf" id="post-' . e($templateSlug) . '">';
        echo '    <div class="metabox__header">';
        echo '        <h3>' . e($groupRow->title) . '</h3>';
        echo '        <div class="metabox__actions">';
        echo '            <a href="' . admin_url('bm-custom-fields', 'edit', $groupRow->id) . '" tooltip="Chỉnh sửa nhóm trường"><i class="fa-solid fa-gear"></i></a>';
        echo '            <div class="metabox__btn down"></div>';
        echo '        </div>';
        echo '    </div>';
        echo '    <div class="metabox__inside">';
        
        // 🛑 NẾU CÓ CHỌN TAB: Bọc cấu trúc giao diện Tab bên ngoài cùng
        if ($hasTab) {
            echo '        <div class="'.$tabClass.'" data-tabs>';
            
            // --- BƯỚC A: RENDER THANH TIÊU ĐỀ NAV TABS ---
            echo '            <div class="bm-tabs-wrapper">';
            echo '                <ul class="bm-tabs">';
            $isFirstTabItem = true;
            foreach ($fieldsConfig as $field) {
                if (($field['type'] ?? '') === 'tab') {
                    $tabActive = $isFirstTabItem ? 'active' : '';
                    echo '            <li class="bm-tab ' . $tabActive . '" data-tab-target="#tab-' . e($templateSlug) . '-' . e($field['key']) . '">';
                    echo '                ' . e($field['label']);
                    echo '            </li>';
                    $isFirstTabItem = false;
                }
            }
            echo '                </ul>';
            echo '            </div>';

            // --- BƯỚC B: MỞ ĐẦU VÙNG CHỨA NỘI DUNG TABS ---
            echo '            <div class="bm-tab-content">';
        }

        // =========================================================================
        // BƯỚC C: VÒNG LẶP RENDER CÁC FIELD CON VÀ TỰ ĐỘNG BỌC FIELD-CONTAINER
        // =========================================================================
        $isTabOpen = false;
        $isFirstContent = true;
        $isContainerOpen = false; // Biến cờ kiểm tra xem div.bm-field-container có đang mở không

        foreach ($fieldsConfig as $field) {
            $fieldType = $field['type'] ?? 'text';
            $fieldKey  = $field['key'];

            // 🌟 SỰ KIỆN 1: GẶP THẺ TAB
            if ($hasTab && $fieldType === 'tab') {
                // Nếu đang có container của field thường mở, đóng nó lại trước
                if ($isContainerOpen) {
                    echo '        </div>'; // Đóng div.bm-field-container
                    $isContainerOpen = false;
                }
                // Nếu đang có tab cũ mở, đóng tab cũ lại
                if ($isTabOpen) {
                    echo '            </div>'; // Đóng div[data-tab-content] cũ
                }
                
                $contentShow = $isFirstContent ? 'show fade-in' : '';
                echo '            <div id="tab-' . e($templateSlug) . '-' . e($fieldKey) . '" data-tab-content class="' . $contentShow . '">';
                
                $isTabOpen = true;
                $isFirstContent = false;
                continue; // Bỏ qua không render thẻ input cho Tab
            }

            // Nếu có tab nhưng file JSON có field nằm trước thẻ Tab đầu tiên (Đề phòng cấu hình lỗi)
            if ($hasTab && !$isTabOpen) {
                echo '            <div id="tab-' . e($templateSlug) . '-default" data-tab-content class="show">';
                $isTabOpen = true;
            }

            // 🌟 SỰ KIỆN 2: ĐÓNG/MỞ DIV.BM-FIELD-CONTAINER CHO CÁC FIELD THƯỜNG
            if (!in_array($fieldType, $specialFields)) {
                // Nếu là field thường và CHƯA mở container -> Tiến hành mở thẻ bọc
                if (!$isContainerOpen) {
                    echo '        <div class="bm-field-container">';
                    $isContainerOpen = true;
                }
            } else {
                // Nếu gặp field đặc biệt (ví dụ: repeater) và container của field thường TRƯỚC ĐÓ đang mở -> Phải đóng lại
                if ($isContainerOpen) {
                    echo '        </div>'; // Đóng div.bm-field-container cũ lại để nhường chỗ cho repeater đứng độc lập
                    $isContainerOpen = false;
                }
            }

            // --- TIẾN HÀNH RENDER INPUT CỦA FIELD ---
            $value     = $savedValues[$fieldKey] ?? '';
            $inputName = "fields[{$templateSlug}][{$fieldKey}]";
            $inputId   = "fields_{$templateSlug}_{$fieldKey}";
            $folderUpload = get_folder_upload();

            if (View::exists("bm-custom-fields::admin.fields.$fieldType")) {
                echo View::make("bm-custom-fields::admin.fields.$fieldType", [
                    'field'        => $field,
                    'value'        => $value,
                    'inputName'    => $inputName,
                    'inputId'      => $inputId,
                    'templateSlug' => $templateSlug,
                    'folderUpload' =>  $folderUpload
                ])->render();
            }
        }

        // =========================================================================
        // BƯỚC D: ĐÓNG CÁC THẺ HTML CÒN SÓT LẠI THEO ĐÚNG THỨ TỰ CẤU TRÚC
        // =========================================================================
        
        // 1. Nếu div.bm-field-container của nhóm field cuối cùng vẫn đang mở -> Đóng nó lại
        if ($isContainerOpen) {
            echo '        </div>'; 
        }

        // 2. Nếu cấu trúc Tab đang chạy -> Đóng phân đoạn nội dung tab cuối và đóng khung Tab lớn
        if ($hasTab) {
            if ($isTabOpen) {
                echo '            </div>'; // Đóng div[data-tab-content] cuối cùng
            }
            echo '            </div>';     // Đóng div.bm-tab-content
            echo '        </div>';         // Đóng div.bm-product-overview__tab
        }

        echo '    </div>'; // End div.metabox__inside
        echo '</div>'; // End div.metabox
    }

    /**
     * Xử lý lưu chuẩn hóa và đồng bộ hóa mảng dữ liệu động
     */
    public static function saveData($id)
    {
        // 🌟 SỬ DỤNG HẰNG SỐ CORE
        $type = defined('PAGENOW') ? PAGENOW : 'page'; 

        $page = DB::table('bm_pages')->where('id', $id)->first();
        if (!$page) return;

        $group = DB::table('bm_cf_groups')
            ->where('field_type', $page->template)
            ->first();

        if (!$group) return;

        $groupActive = ((int)$group->status === 1);
        $templateSlug = basename($group->field_type);

        // Lấy toàn bộ mảng fields từ Request gửi lên
        $allFields = request('fields', []);

        // Trích xuất chính xác cụm dữ liệu nằm trong slug của template hiện tại
        $formData = $allFields[$templateSlug] ?? [];

        // Hàm phụ để kiểm tra xem một mảng (bất kể sâu bao nhiêu) có thực sự chứa dữ liệu hay không
        $hasActualData = function($array) use (&$hasActualData) {
            foreach ($array as $value) {
                if (is_array($value)) {
                    if ($hasActualData($value)) return true;
                } else {
                    if ($value !== null && $value !== '') return true;
                }
            }
            return false;
        };

        // 3. Nếu cụm dữ liệu này rỗng hoặc tất cả các input bên trong đều trống trơn
        if (empty($formData) || !$hasActualData($formData)) {
            
            // 🛑 NẾU GROUP ĐANG BẬT: User xóa trắng form -> Tiến hành dọn dẹp xóa dòng dữ liệu cũ
            if ($groupActive) {
                DB::table('bm_cf_data')
                    ->where('object_id', $id)
                    ->where('object_type', $type)
                    ->delete();
            }
            
            // 🛑 NẾU GROUP ĐANG TẮT: Giữ nguyên hiện trạng dữ liệu cũ trong DB
            return;
        }

        // 🌟 Chuẩn hóa mảng dữ liệu (Xử lý dọn dẹp các index thừa từ Repeater nếu có)
        if (function_exists('normalize_fields_recursive')) {
            $formData = normalize_fields_recursive($formData);
        } else {
            // Xử lý re-index thủ công cho các trường Repeater nếu hàm helper chưa load kịp
            foreach ($formData as $key => $val) {
                if (is_array($val)) {
                    $formData[$key] = array_values($val);
                }
            }
        }

        // 🔄 ĐỔI SANG JSON: Mã hóa JSON (bảo lưu nguyên vẹn ký tự Unicode/tiếng Việt có dấu)
        $jsonString = json_encode($formData, JSON_UNESCAPED_UNICODE);

        $existing = DB::table('bm_cf_data')
            ->where('object_id', $id)
            ->where('object_type', $type)
            ->first();

        // Nếu chưa tồn tại record dữ liệu cho Page này -> Thêm mới
        if (!$existing) {
            DB::table('bm_cf_data')->insert([
                'object_id'   => $id,
                'object_type' => $type,
                'field_data'  => $jsonString, // Lưu JSON string
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
            return;
        }

        // Nếu đã có record và dữ liệu trong form có sự thay đổi -> Cập nhật
        if ($existing->field_data !== $jsonString) {
            DB::table('bm_cf_data')
                ->where('id', $existing->id)
                ->update([
                    'field_data' => $jsonString, // Cập nhật JSON string
                    'updated_at' => now(),
                ]);
        }
    }

    public static function filter_options_by_language($items, $postType, $objectId) {
        // 1. Kiểm tra an toàn: Nếu không có bảng translations hoặc không có hàm lấy dữ liệu ngôn ngữ -> Trả về mảng gốc
        if (!function_exists('pll_get_languages_data')) {
            return $items;
        }

        // 2. Lấy ngôn ngữ hiện tại của bài viết/trang đang chỉnh sửa
        $translation = DB::table('bm_translations')
            ->where('object_id', $objectId)
            ->where('object_type', TAXONOMY)
            ->first();

        $currentLang = $translation->lang ?? pll_get_languages_data()['default_code'];

        // 3. Lấy danh sách các ID hợp lệ thuộc ngôn ngữ hiện tại
        $validObjectIds = DB::table('bm_translations')
            ->where('object_type', $postType)
            ->where('lang', $currentLang)
            ->pluck('object_id')
            ->toArray();

        // 4. Lọc mảng dữ liệu ban đầu, chỉ giữ lại các item có ID nằm trong danh sách ngôn ngữ hiện tại
        return array_filter($items, function($item) use ($validObjectIds) {
            return in_array($item->id, $validObjectIds);
        });
    }
}