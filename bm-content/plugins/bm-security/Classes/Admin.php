<?php 
namespace BmContent\Plugins\BmSecurity\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmSecurity\Models\BlockedIpModel;
use BmContent\Plugins\BmSecurity\Models\SecurityLogModel;

class Admin {
    public static function init() {            
        add_filter('admin_menu', [self::class, 'register_admin_menu']);   
        
        if (function_exists('bm_register_cron')) {
            // 1. Đăng ký Cron Job dọn dẹp file tạm vào DB
            bm_register_cron(
                'bm_security_clean_expired_ips',    // Hook name riêng
                'Xóa danh sách IP hết hạn bị khóa',      // Tên tác vụ
                'hourly',                        // Chu kỳ chạy (vd: daily hoặc hourly)
                'bm-security'                      // Tên plugin
            );

            // Đăng ký Cron Job dọn dẹp Log cũ (chạy Hàng ngày - daily)
            bm_register_cron(
                'bm_security_clean_old_logs',
                'Xóa nhật ký bảo mật cũ quá 30 ngày',
                'daily',
                'bm-security'
            );
        }

        add_action('deactivate_plugin_bm-security', function () {
            if (function_exists('bm_unregister_cron')) {
                bm_unregister_cron('bm_security_clean_expired_ips');
                bm_unregister_cron('bm_security_clean_old_logs');
            }
        });

        // Lắng nghe hook để thực thi
        add_action('bm_security_clean_old_logs', [self::class, 'handle_clean_old_logs']);
        add_action('bm_security_clean_expired_ips', [self::class, 'handle_clean_expired_ips']);
    }

    /**
     * Thực thi xóa nhật ký bảo mật đã quá hạn (VD: > 30 ngày)
     */
    public static function handle_clean_old_logs() 
    {
        $days = (int) get_option('bm_security_retention_days', 30); // Lấy cấu hình số ngày, mặc định 30
        
        SecurityLogModel::where('created_at', '<', now()->subDays($days))->delete();
    }

    /**
     * Thực thi xóa các IP đã hết hạn
     */
    public static function handle_clean_expired_ips() {
        // Xóa các IP có blocked_until không null và nhỏ hơn thời gian hiện tại
        BlockedIpModel::whereNotNull('blocked_until')
            ->where('blocked_until', '<', now())
            ->delete();
    }

    public static function register_admin_menu($menus) {
        $optionMenu = array_pop($menus);
        
        $formMenu = array(
            'title' => 'BM Security',
            'route' => 'bm-security',
            'icon'  => 'fa-solid fa-shield-halved',
            'menu_order' => 12,
            'children' => array(
                array(
                    'title' => 'Nhật ký bảo mật',
                    'route' => 'bm-security', // Trỏ trực tiếp về trang Log chính
                ),
                array(
                    'title' => 'Danh sách IP bị cấm',
                    'route' => 'bm-security/blocked-ips',
                ),
                array(
                    'title' => 'Cấu hình bảo mật',
                    'route' => 'bm-security/settings',
                ),
            )
        );

        $formMenu['children'] = array_map(function ($child) {
            return (object) $child;
        }, $formMenu['children']);

        $formMenu = (object) $formMenu;

        $menus = array_merge($menus, array('security' => $formMenu, 'options' => $optionMenu));
        
        $menus = array_values($menus);

        usort($menus, function ($a, $b) {
            return ($a->menu_order ?? 999) <=> ($b->menu_order ?? 999);
        });

        return $menus;
    }
}