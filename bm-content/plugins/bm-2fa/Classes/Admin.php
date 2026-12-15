<?php 
namespace BmContent\Plugins\Bm2FA\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use BmContent\Plugins\Bm2FA\Services\OtpService;
use BmAdmin\Core\Services\BmAuth; 

class Admin {
    public static function init() {            
        // add_filter('admin_menu', [self::class, 'register_admin_menu']);
        add_filter('admin_sub_menu_options', [self::class, 'register_admin_sub_menu'], 10, 2);
        add_filter('bm_after_login_response', [self::class, 'handleOtpLoginFlow'], 10, 3);
        add_action('bm_auth_middleware_extra_check', [self::class, 'pluginCheckOtpAction'], 10, 2);
        add_filter('bm_admin_route_middleware', [self::class, 'add_middleware']);
        add_filter('bm_admin_modules_list', [self::class, 'admin_modules_list']);  
    }

    public static function admin_modules_list($modules) {
        $modules[] = 'bm-2fa';
        return $modules;
    }

    public static function register_admin_menu($menus) {
        $optionMenu = array_pop($menus);
        $formMenu = array(
            'title' => 'BM 2FA',
            'route' => 'bm-2fa',
            'icon' => 'fa-solid fa-shield-halved',
            'menu_order' => 12,
            'children' => array(
                array(
                    'title' => 'BM 2FA',
                    'route' => 'bm-2fa',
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
            'title'      => 'BM 2FA',
            'title_en'   => 'BM 2FA',
            'route'      => 'options/bm-2fa',
            'menu_order' => 8,
            'active'     => 1
        ];

        // Thêm vào cuối danh sách (nằm dưới SMTP)
        $children[] = $newSubMenu;

        return $children;
    }

    /**
     * Xử lý luồng OTP ngay sau khi Core xác thực xong User/Pass
     */
    public static function handleOtpLoginFlow($response, $user, $isAjax) 
    {
        // Nếu KHÔNG bật OTP trong cài đặt plugin
        if (!(int) get_option('otp_enabled', 1)) {
            return $response; // Trả về response gốc của core (vào thẳng admin)
        }

        // NẾU BẬT OTP:
        // 1. Gửi mã OTP
        OtpService::sendOtp($user);
        
        // 2. Lưu ID user vào session để biết đang xác thực cho ai ở màn hình nhập mã
        session(['otp_user_id' => $user->id]);
        
        // 3. Đánh dấu là CHƯA xác thực OTP (Để Middleware chặn lại)
        session(['otp_verified' => false]);

        // 🔥 THÊM DÒNG NÀY: Đánh dấu luồng OTP đang kích hoạt (vừa mới bấm nút Login xong)
        session(['otp_flow_active' => true]);
        
        // 🔥 THÊM DÒNG NÀY: Xóa thông báo thành công của Core để tránh bị hiển thị lem nhem ở màn hình OTP
        session()->forget('success');

        // 4. Bắt buộc chuyển hướng sang trang nhập OTP
        if ($isAjax) {
            return Response::json([
                'success'  => true,
                'redirect' => admin_url('otp'),
                'message'  => 'Vui lòng nhập mã OTP.'
            ]);
        }

        return redirect(admin_url('otp'))->with('notice', 'Vui lòng nhập mã OTP.');
    }

    /**
     * Xử lý chặn và ép nhảy trang nếu chưa qua chốt OTP
     * * @param \Illuminate\Http\Request $request
     * @param mixed $user
     */
    public static function pluginCheckOtpAction($request, $user)
    {
        // 1. Nếu không bật OTP -> Thoát ra để Core chạy tiếp
        if ((int) get_option('otp_enabled', 1) !== 1) {
            return; 
        }

        // 2. Nếu đã xác thực OTP xong -> Thoát ra để Core chạy tiếp
        if (session('otp_verified') === true) {
            return;
        }

        // 3. Nếu chưa xác thực OTP -> Kiểm tra xem có phải đang ở trang nhập mã không
        if (!$request->is('bm-admin/otp*')) {
            
            // 🔥 THAY ĐỔI TẠI ĐÂY: Nếu họ cố tình truy cập trang admin khác khi chưa qua chốt OTP
            // Chúng ta hủy phiên đăng nhập luôn thay vì chỉ redirect thông thường
            BmAuth::logout();
            session()->forget(['otp_verified', 'otp_flow_active']);
            
            $redirect = redirect(url('bm-login'))->with('error', 'Bạn đã rời khỏi luồng xác thực. Vui lòng đăng nhập lại.');
            $redirect->send();
        }
    }

    public static function add_middleware($middlewares)
    {
        $middlewares[] = \BmContent\Plugins\Bm2FA\Middleware\EnsureOtpVerifiedMiddleware::class;
        return $middlewares;
    }
}