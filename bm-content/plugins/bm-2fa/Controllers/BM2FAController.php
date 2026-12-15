<?php
namespace BmContent\Plugins\Bm2FA\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Support\Facades\DB; // Import DB Facade
use Illuminate\Http\Request;

class BM2FAController extends BaseController
{
    public function index()
    {
        return view('bm-2fa::index');
    }

    public function update(Request $request) {
        $settings = $request->input();
        $settings = array_diff_key($settings, array('_token' => true, 'submitted' => true));

        if(!$request->has('otp_enabled')) {
            $settings['otp_enabled'] = 0;
        }

        // Cập nhật các option
        foreach ($settings as $key => $value) {            
            update_option($key, $value);
        }

        return redirect()->back()->with('success', 'Cập nhật thành công!');
    }
}
