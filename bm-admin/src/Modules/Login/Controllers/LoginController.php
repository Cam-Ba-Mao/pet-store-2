<?php
namespace BmAdmin\Modules\Login\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use BmAdmin\Modules\User\Models\BmUser;
use BmAdmin\Core\Services\BmAuth;
use Illuminate\Support\Facades\Response;

class LoginController extends BaseController
{
    public function showLoginForm()
    {
        if (BmAuth::check()) {
            return redirect(admin_url());
        }

        // ✅ Kiểm tra cookie remember
        $rememberToken = Cookie::get('bm_remember');
        if ($rememberToken) {
            $cookieData = json_decode(base64_decode($rememberToken), true);

            if (!empty($cookieData['id']) && !empty($cookieData['token'])) {
                $user = BmUser::find($cookieData['id']);
                if ($user && $user->remember_token) {
                    // Hash lại token từ cookie
                    $hashedToken = hash('sha256', $cookieData['token']);

                    // So sánh an toàn
                    if (hash_equals($user->remember_token, $hashedToken)) {
                        // ✅ Cookie hợp lệ → đăng nhập lại
                        BmAuth::login($user, true);
                        return redirect(admin_url());
                    }
                }
            }
        }
    
        return view('login::index');
    }

    public function login(Request $request){
        $validator = Validator::make($request->all(), [
            'log' => 'required',
            'pwd' => 'required|min:6',
            'inputProtect' => 'required',
        ], [
            'log.required' => 'Vui lòng nhập tên người dùng hoặc email',
            'pwd.required' => 'Vui lòng nhập mật khẩu',
            'pwd.min' => 'Mật khẩu phải có ít nhất 6 ký tự',
            'inputProtect.required' => 'Vui lòng nhập mật khẩu bảo vệ',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Kiểm tra mật khẩu bảo vệ
        if ($request->inputProtect !== get_option('protect_pass')) {
            // 🪝 HOOK: Bắn sự kiện đăng nhập thất bại
            if (function_exists('do_action')) {
                do_action('bm_login_failed', $request->ip(), $request->input('log'), $request, 'wrong_maintenance_pass');
            }

            return back()->with('error', 'Mật khẩu bảo vệ không đúng.');
        }

        $user = BmUser::where('user_login', $request->log)
            ->orWhere('user_email', $request->log)
            ->first();

        if (!$user || !Hash::check($request->pwd, $user->user_pass)) {
            // 🪝 HOOK: Bắn sự kiện đăng nhập thất bại
            if (function_exists('do_action')) {
                do_action('bm_login_failed', $request->ip(), $request->input('log'), $request, 'login_failed');
            }

            return back()->with('error', 'Sai thông tin đăng nhập.');
        }

        return $this->completeLogin($user, 'login', false, $request->has('rememberme'));
    }

    public function logout()
    {
        BmAuth::logout();
        session()->forget([
            'otp_verified',
            'otp_user_id',
        ]);
     
        if (function_exists('bm_cart')) {
            bm_cart()->resetSyncFlag();
        }

        return redirect(url('bm-login'))->with('success', 'Đăng xuất thành công.');
    }

    /* =========================================================
     *  HELPER FUNCTIONS
     * ========================================================= */
    protected function completeLogin($user, $action = 'login', $isAjax = false, $remember = false)
    {
        BmAuth::login($user, $remember);

        // Đồng bộ cart
        if (function_exists('bm_cart')) {
            bm_cart()->syncSessionToDb();
        }

        log_admin_action($action, $user->id);

        // 1. Chuẩn bị Response mặc định (Vào thẳng Dashboard)
        if ($isAjax) {
            $defaultResponse = Response::json([
                'success'  => true,
                'redirect' => admin_url(),
                'message'  => 'Đăng nhập thành công.'
            ]);
        } else {
            $defaultResponse = redirect(admin_url())->with('success', 'Đăng nhập thành công');
        }

        // 2. Bắn qua Filter để các Plugin (như OTP) thay đổi luồng Response nếu cần
        if (function_exists('apply_filters')) {
            return apply_filters('bm_after_login_response', $defaultResponse, $user, $isAjax);
        }

        // Nếu không có plugin OTP, hệ thống chạy bình thường (không cần OTP)
        return $defaultResponse;
    }
}