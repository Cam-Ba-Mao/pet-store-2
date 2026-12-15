<?php 
namespace BmContent\Plugins\BMHFCM\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class Admin {
    public static function init() {            
        add_filter('admin_menu', [self::class, 'register_admin_menu']); 

        // 1. Cấu hình luật validate và loại bỏ chúng khỏi mảng dữ liệu update của Core
        add_filter(TAXONOMY . '_validation_rules', [self::class, 'extendValidationRules']);
        // 2. Hook hiển thị Metabox Script
        add_action(SCREEN_ID . '_metabox_left', [self::class, 'metaboxScript']);    
        // 3. Lắng nghe hành động lưu dữ liệu (Cả Store và Update)
        add_action('save_post', [self::class, 'saveScriptData'], 10, 3);          
    }

    public static function register_admin_menu($menus) {
        $optionMenu = array_pop($menus);
        $formMenu = array(
            'title' => 'BM HFCM',
            'route' => 'bm-hfcm',
            'icon'  => [
                'svg' => '<svg class="wpcode-icon wpcode-icon-logo" width="36" height="34" viewBox="-10 -6 80 80" fill="#a7aaad" xmlns="http://www.w3.org/2000/svg" id=""><path fill-rule="evenodd" clip-rule="evenodd" d="M57.5706 64H6.56732C2.89985 64 0 61.1064 0 57.4468V6.55319C0 2.89362 2.89985 0 6.56732 0H57.5706C61.2381 0 64.1379 2.89362 64.1379 6.55319V57.4468C64.1379 61.1064 61.2381 64 57.5706 64ZM15.863 52.0855C15.5219 52.0855 15.0954 52.0004 14.7543 51.9153C13.2191 51.3196 12.4515 49.6175 13.0485 48.0855L26.439 13.7877C27.036 12.2558 28.7418 11.4898 30.277 12.0855C31.8122 12.6813 32.5798 14.3834 31.9828 15.9153L18.6776 50.2132C18.2512 51.4047 17.0571 52.0855 15.863 52.0855ZM35.0534 47.7445C35.6504 48.3403 36.418 48.5956 37.1856 48.5956C37.9532 48.5956 38.7208 48.3403 39.3179 47.7445L49.8085 37.3616C51.6849 35.4892 51.6849 32.3403 49.8085 30.468L39.3179 19.9999C38.2091 18.8084 36.3327 18.8084 35.1386 19.9999C33.9446 21.1063 33.9446 22.9786 35.1386 24.1701L44.7764 33.8722L35.0534 43.5743C33.8593 44.6807 33.8593 46.5531 35.0534 47.7445Z" fill="#a7aaad"/></svg>'
            ],
            'menu_order' => 12,
            'children' => array(
                array(
                    'title' => 'Snippets',
                    'route' => 'bm-hfcm',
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

    /**
     * Đồng bộ cấu hình luật validation
     */
    public static function extendValidationRules($rules)
    {
        $rules['snippet'] = 'nullable|string';
        return $rules;
    }

    /**
     * Hiển thị Metabox ngoài view edit/create (Dùng duy nhất 1 hàm này)
     */
    public static function metaboxScript($object = null) {
        if (View::exists("bm-hfcm::admin.metabox")) {
            if ($object && isset($object->id)) {
                if(TAXONOMY == 'post') {
                    $object->meta_script = get_post_meta($object->id, 'snippet', true);
                }

                if(TAXONOMY == 'page') {
                    $object->meta_script = get_page_meta($object->id, 'snippet', true);
                }

            }

            echo View::make("bm-hfcm::admin.metabox", ['object' => $object])->render();
        }
    }

    public static function saveScriptData($objectId, $modelInstance, $isNew = false)
    {
        $request = request();
        if ($request->has('snippet')) {
            $snippet = $request->input('snippet');

            // Lưu dữ liệu snippet vào bảng meta của post hoặc page
            if(TAXONOMY == 'post') {
                update_post_meta($objectId, 'snippet', $snippet);
            }

            if(TAXONOMY == 'page') {
                update_page_meta($objectId, 'snippet', $snippet);
            }
        }
    }
}