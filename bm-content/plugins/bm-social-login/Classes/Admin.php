<?php 
namespace BmContent\Plugins\BmSocialLogin\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use BmAdmin\Modules\User\Models\BmUser;

class Admin {
    public static function init() {            
        // add_filter('admin_menu', [self::class, 'register_admin_menu']);      
        add_filter('admin_sub_menu_options', [self::class, 'register_admin_sub_menu'], 10, 2);      
        add_action('bm_admin_login_social_buttons', [self::class, 'render_social_login_buttons']);         
        add_action('bm_admin_profile_row_field', [self::class, 'render_field_zalo_profile']);         
    }

    public static function register_admin_sub_menu($children, $parentMenu) {
        // $children đang là một mảng/collection các submenu lấy từ DB
        // dd($children);

        $newSubMenu = (object) [
            'id'         => 999, // ID ảo hoặc route unique
            'parent_id'  => $parentMenu->id,
            'title'      => 'BM Social Login',
            'title_en'   => 'BM Social Login',
            'route'      => 'options/bm-social-login',
            'menu_order' => 7,
            'active'     => 1
        ];

        // Thêm vào cuối danh sách (nằm dưới SMTP)
        $children[] = $newSubMenu;

        return $children;
    }

    public static function register_admin_menu($menus) {
        $optionMenu = array_pop($menus);
        $formMenu = array(
            'title' => 'BM Social Login',
            'route' => 'bm-social-login/google',
            'icon' => 'fa-brands fa-google',
            'menu_order' => 12,
            'children' => array(
                array(
                    'title' => 'Google Login',
                    'route' => 'bm-social-login/google',
                ),
                array(
                    'title' => 'Zalo Login',
                    'route' => 'bm-social-login/zalo',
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

    public static function render_social_login_buttons() {
        // Lấy data cấu hình từ hệ thống
        $data = [
            'googleEnabled' => get_option('bm_sl_google_login_enabled'),
            'zaloEnabled'   => get_option('bm_sl_zalo_login_enabled'),
        ];

        // Render file blade của plugin thông qua View Hint (Namespace của View)
        echo view('bm-social-login::login-buttons', $data)->render();
    }

    public static function render_field_zalo_profile() {
        $id = session('user_id');
        // Lấy data cấu hình từ hệ thống
        $data = [
            'user' => BmUser::with('metas')->findOrFail($id),
        ];

        // Render file blade của plugin thông qua View Hint (Namespace của View)
        echo view('bm-social-login::admin.field-zalo-profile', $data)->render();
    }
}