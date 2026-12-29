<?php
namespace BmContent\Plugins\BmSocialLogin\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Support\Facades\DB; 
use Illuminate\Http\Request;

class SocialLoginController extends BaseController
{
    public function index(Request $request)
    {
        // Đường dẫn này không đi qua bộ kiểm tra quyền của trang quản trị, nên tự kiểm tra ở đây
        abort_unless(session('user_role') === 'administrator' || user_can('options', 'edit'), 403);

        $folderUpload = get_folder_upload();

        if ($request->isMethod('post')) {
            $settings = $request->input();
            
            // Loại bỏ các field hệ thống/bổ trợ
            $settings = array_diff_key($settings, array(
                '_token' => true, 
                'submitted' => true, 
                'tab_provider' => true
            ));

            $provider = $request->input('tab_provider');

            // Nếu người dùng submit từ Tab Google -> Chỉ xử lý checkbox của Google
            if ($provider === 'google') {
                $settings['bm_sl_google_login_enabled'] = $request->has('bm_sl_google_login_enabled') ? 1 : 0;
                $settings['bm_sl_change_popup']         = $request->has('bm_sl_change_popup') ? 1 : 0;
                $settings['bm_sl_allow_register']       = $request->has('bm_sl_allow_register') ? 1 : 0;
            }

            // Nếu người dùng submit từ Tab Zalo -> Chỉ xử lý checkbox của Zalo
            if ($provider === 'zalo') {
                $settings['bm_sl_zalo_login_enabled'] = $request->has('bm_sl_zalo_login_enabled') ? 1 : 0;
            }

            // Chỉ lưu cài đặt của plugin này
            $settings = array_filter($settings, fn ($key) => str_starts_with($key, 'bm_sl_'), ARRAY_FILTER_USE_KEY);

            // Cập nhật các option vào DB
            foreach ($settings as $key => $value) {            
                update_option($key, $value);
            }

            return redirect()->back()->with('success', 'Cập nhật thành công!');
        }

        return view('bm-social-login::admin.index', compact('folderUpload'));
    }
}