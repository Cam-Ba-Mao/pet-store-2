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
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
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

        return view('login::index');
    }

    public function login(Request $request){
        // Mật khẩu bảo vệ là tùy chọn: để trống trong Cài đặt thì không hỏi
        $protectPass = (string) get_option('protect_pass');

        $validator = Validator::make($request->all(), [
            'log' => 'required|string|max:255',
            'pwd' => 'required|string|min:6',
            'inputProtect' => $protectPass !== '' ? 'required|string' : 'nullable',
        ], [
            'log.required' => 'Vui lòng nhập tên người dùng hoặc email',
            'pwd.required' => 'Vui lòng nhập mật khẩu',
            'pwd.min' => 'Mật khẩu phải có ít nhất 6 ký tự',
            'inputProtect.required' => 'Vui lòng nhập mật khẩu bảo vệ',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Sai 5 lần thì chờ 15 phút, tính riêng cho từng IP và từng tài khoản
        $throttleKey = 'bm-login:' . Str::lower($request->ip() . '|' . $request->input('log'));
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            return back()->with('error', "Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau {$minutes} phút.");
        }

        // Kiểm tra mật khẩu bảo vệ
        if ($protectPass !== '' && !hash_equals($protectPass, (string) $request->inputProtect)) {
            RateLimiter::hit($throttleKey, 900);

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
            RateLimiter::hit($throttleKey, 900);

            // 🪝 HOOK: Bắn sự kiện đăng nhập thất bại
            if (function_exists('do_action')) {
                do_action('bm_login_failed', $request->ip(), $request->input('log'), $request, 'login_failed');
            }

            return back()->with('error', 'Sai thông tin đăng nhập.');
        }

        RateLimiter::clear($throttleKey);

        if ($user->user_status === 'suspended') {
            return back()->with('error', 'Tài khoản của bạn đã bị khóa.');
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