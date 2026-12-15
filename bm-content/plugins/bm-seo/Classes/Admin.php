<?php 
namespace BmContent\Plugins\BmSEO\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use BmContent\Plugins\BmSEO\Models\NotFoundLogModel;

class Admin {
    public static function init() {            
        add_filter('admin_menu', [self::class, 'register_admin_menu']);    
        
        // 1. Đăng ký Cron Job dọn dẹp Log 404 cũ
        if (function_exists('bm_register_cron')) {
            bm_register_cron(
                'bm_seo_clean_old_404_logs',           // Hook name
                'Xóa Log 404 cũ quá 30 ngày',          // Tên mô tả
                'daily',                               // Chu kỳ chạy hàng ngày
                'bm-seo'                               // Tên plugin
            );
        }

        // 2. Hook xử lý khi BẤM NGỪNG KÍCH HOẠT Plugin
        add_action('deactivate_plugin_bm-seo', function () {
            if (function_exists('bm_unregister_cron')) {
                bm_unregister_cron('bm_seo_clean_old_404_logs');
            }
        });

        // 2. Thêm action xử lý xóa
        add_action('bm_seo_clean_old_404_logs', [self::class, 'handle_clean_404_logs']);
    }

    /**
     * Tác vụ thực thi xóa log 404 cũ hơn 30 ngày
     */
    public static function handle_clean_404_logs() {
        NotFoundLogModel::where('updated_at', '<', now()->subDays(30))->delete();
    }

    public static function register_admin_menu($menus) {
        $optionMenu = array_pop($menus);
        $formMenu = array(
            'title' => 'BM SEO',
            'route' => 'bm-seo',
            'icon' => 'fa-brands fa-superpowers',
            'menu_order' => 12,
            'children' => array(
                array(
                    'title' => 'Hiển thị khi tìm kiếm',
                    'route' => 'bm-seo',
                ),
                array(
                    'title' => 'Robots',
                    'route' => 'bm-seo/robots',
                ),
                array(
                    'title' => 'Schema JSON-LD',
                    'route' => 'bm-seo/schema',
                ),
                array(
                    'title' => 'XML Sitemaps',
                    'route' => 'bm-seo/sitemap',
                ),
                array(
                    'title' => 'Redirects',
                    'route' => 'bm-seo/redirects',
                ),
                array(
                    'title' => 'Log 404',
                    'route' => 'bm-seo/logs-404',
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