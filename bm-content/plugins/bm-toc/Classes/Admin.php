<?php 
namespace BmContent\Plugins\BmToc\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class Admin {
    public static function init() {            
        // add_filter('admin_menu', [self::class, 'register_admin_menu']);  
        add_filter('admin_sub_menu_options', [self::class, 'register_admin_sub_menu'], 10, 2);   
        // Hook hiển thị thuộc tính bật tắt Toc từng trang, bài viết
        add_action(SCREEN_ID . '_attributes_fields', [self::class, 'addattributeToc']);   
        // Lắng nghe hành động lưu dữ liệu (Cả Store và Update)
        add_action('save_post', [self::class, 'saveTocData'], 10, 3);        
    }

    public static function addattributeToc($object) {
        if (View::exists("bm-toc::admin.fields.toc_enable_post")) {
            if (is_array($object)) {
                $object = (object) $object; 
            }
            
            echo View::make("bm-toc::admin.fields.toc_enable_post", [
                'object' => $object,
            ])->render();
        }
    }

        /**
     * Tự động bứng và lưu trữ dữ liệu bài viết/trang vào bảng meta
     */
    public static function saveTocData($objectId, $modelInstance, $isNew = false)
    {
        $request = request();
        
        $className = get_class($modelInstance);
        $objectType = 'post';
        if (str_contains($className, 'PageModel')) {
            $objectType = 'page';
        }

        $isEnableToc = $request->input('bm_toc_enable_post', 0) ? 1 : 0;
        
        if ($objectType === 'post') {
            update_post_meta($objectId, 'bm_toc_enable_post', $isEnableToc);
        } elseif ($objectType === 'page') {
            update_page_meta($objectId, 'bm_toc_enable_post', $isEnableToc);
        }
    }

    public static function register_admin_menu($menus) {
        $optionMenu = array_pop($menus);
        $formMenu = array(
            'title' => 'Hello',
            'route' => 'hello',
            'icon' => 'fa-solid fa-user',
            'menu_order' => 12,
            'children' => array(
                array(
                    'title' => 'Hello',
                    'route' => 'hello',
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

    public static function register_admin_sub_menu($children, $parentMenu) {
        // $children đang là một mảng/collection các submenu lấy từ DB
        // dd($children);

        $newSubMenu = (object) [
            'id'         => 999, // ID ảo hoặc route unique
            'parent_id'  => $parentMenu->id,
            'title'      => 'BM Table of Contents',
            'title_en'   => 'BM Table of Contents',
            'route'      => 'options/bm-toc',
            'menu_order' => 8,
            'active'     => 1
        ];

        // Thêm vào cuối danh sách (nằm dưới SMTP)
        $children[] = $newSubMenu;

        return $children;
    }
}