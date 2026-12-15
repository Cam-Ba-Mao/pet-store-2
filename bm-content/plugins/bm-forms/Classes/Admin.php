<?php 
namespace BmContent\Plugins\BMForms\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class Admin {
    public static function init() {            
        add_filter('admin_menu', [self::class, 'register_admin_menu']);   
        add_filter('bm_admin_modules_list', [self::class, 'admin_modules_list']);   
        add_filter('bm_admin_modules_default_actions', [self::class, 'admin_modules_default_actions']);   
    }

    public static function register_admin_menu($menus) {
        $optionMenu = array_pop($menus);
        $formMenu = array(
            'title' => 'BM Forms',
            'route' => 'bm-forms',
            'icon'  => 'fa-brands fa-wpforms',
            'menu_order' => 11,
            'children' => array(
                array(
                    'title' => 'Tất cả Form',
                    'route' => 'bm-forms',
                ),
                array(
                    'title' => 'Add New Form',
                    'route' => 'bm-forms/create',
                ),
                array(
                    'title' => 'Google Sheet',
                    'route' => 'bm-forms/googlesheet/connect',
                ),
                array(
                    'title' => 'Cài đặt',
                    'route' => 'bm-forms/settings',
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

    public static function admin_modules_list($modules) {
        $modules[] = 'bmforms';
        return $modules;
    }
    
    public static function admin_modules_default_actions($actions) {
        $actions['bmforms'] = ['index', 'create'];
        return $actions;
    }
}