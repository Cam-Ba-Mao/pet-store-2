<?php
namespace BmContent\Plugins\BMForms\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BMForms\Models\FormModel;
use BmContent\Plugins\BMForms\Models\FormEntryModel;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SettingsController extends Controller
{    
    public function settings(Request $request)
    {
        if ($request->isMethod('post')) {
            $settings = $request->input();
            
            // Loại bỏ các key hệ thống / bổ trợ không lưu trực tiếp
            $settings = array_diff_key($settings, array(
                '_token'       => true, 
                'submitted'    => true, 
                'tab_provider' => true
            ));

            $provider = $request->input('tab_provider');

            // Xử lý logic theo từng Tab
            if ($provider === 'google_oauth') {
                // Tab Google OAuth 2.0: Lưu Client ID & Client Secret
                // Các field dạng text được tự động lưu bên dưới qua foreach
            }

            if ($provider === 'google_recaptcha') {
                // Tab Google reCAPTCHA: Xử lý checkbox bật/tắt
                $settings['bm_forms_g_recaptcha_enable'] = $request->has('bm_forms_g_recaptcha_enable') ? 1 : 0;
            }

            // Cập nhật tất cả các options vào Database
            foreach ($settings as $key => $value) {            
                update_option($key, $value);
            }

            return redirect()->back()->with('success', 'Cập nhật cài đặt thành công!');
        }

        return view('bm-forms::admin.settings');
    }
}