<?php
namespace BmContent\Plugins\BmRelease\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class Admin
{
    public static function init()
    {
        add_filter('admin_menu', [self::class, 'menu']);
    }

    public static function menu($menus)
    {
        if (session('user_role') !== 'administrator') return $menus;

        $menus = array_values((array) $menus);
        $menus[] = (object) [
            'title' => 'Phát hành',
            'route' => 'bm-release',
            'icon' => 'fa-solid fa-box-archive',
            'menu_order' => 14,
            'children' => [],
        ];
        usort($menus, fn ($a, $b) => ($a->menu_order ?? 999) <=> ($b->menu_order ?? 999));

        return $menus;
    }
}
