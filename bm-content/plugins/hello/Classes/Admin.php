<?php 
    namespace BmContent\Plugins\Hello\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

    use Illuminate\Support\Facades\DB;

    class Admin {
        public static function init() {            
            add_filter('admin_menu', [self::class, 'register_admin_menu']);               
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
    }