<?php 
namespace BmContent\Plugins\InternalLinks\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class Admin
{
    public static function init()
    {
        add_filter('admin_menu', [__CLASS__, 'register_admin_menu']);
    }

    public static function register_admin_menu($menus)
    {
        $optionMenu = array_pop($menus);

        $formMenu = array(
            'title' => __('internal-links::messages.plugin_name'),
            'route' => 'internal-links',
            'icon'  => 'fas fa-link',
            'menu_order' => 12,
            'children' => array(
                array(
                    'title' => __('internal-links::messages.all_items'),
                    'route' => 'internal-links',
                ),
                array(
                    'title' => __('internal-links::messages.add_new'),
                    'route' => 'internal-links/create',
                ),
                array(
                    'title' => __('internal-links::messages.setting'),
                    'route' => 'internal-links/setting',
                ),
            )
        );

        // Chuyển từng phần tử trong children thành object
        $formMenu['children'] = array_map(function ($child) {
            return (object) $child;
        }, $formMenu['children']);

        // Ép toàn bộ $formMenu thành object
        $formMenu = (object) $formMenu;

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