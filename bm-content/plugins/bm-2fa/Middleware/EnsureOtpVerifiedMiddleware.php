<?php
namespace BmContent\Plugins\Bm2FA\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Support\Facades\Session;
use BmAdmin\Core\Services\BmAuth;
use BmAdmin\Modules\User\Models\BmUser;

class EnsureOtpVerifiedMiddleware
{
    public function handle($request, Closure $next)
    {
        // 🔥 KIỂM TRA TOÀN HỆ THỐNG: Nếu tính năng OTP bị tắt, cho qua luôn không cần check gì thêm
        $isEnable = (int) get_option('otp_enabled', 1);
        if (!$isEnable) {
            return $next($request);
        }

        // 1️⃣ TỰ ĐỘNG KHÔI PHỤC SESSION (LOGIN & OTP) TỪ COOKIE REMEMBER
        if (!Session::get('otp_verified') && isset($_COOKIE['bm_remember'])) {
            $cookieData = json_decode(base64_decode($_COOKIE['bm_remember']), true);

            if (!empty($cookieData['id']) && !empty($cookieData['token'])) {
                $user = BmUser::find($cookieData['id']);
                
                if ($user && !empty($user->remember_token)) {
                    $hashed = hash('sha256', $cookieData['token']);
                    
                    if (hash_equals($user->remember_token, $hashed)) { 
                        $userRole = $user->role->role_key ?? null; 
                        
                        if (in_array($userRole, ['administrator', 'editor', 'author'])) {
                            Session::put('otp_verified', true);
                        }

                        if (!Session::has('user_id')) {
                            $userData = [
                                'user_id' => $user->id,
                                'user_name' => $user->user_login,
                                'user_role' => $userRole,
                            ];
                            Session::put($userData);
                        }
                    }
                }
            }
        }

        // 2️⃣ Đã xác thực OTP hợp lệ -> Cho phép truy cập
        if (Session::get('otp_verified')) {
            return $next($request);
        }

        // 3️⃣ Các route được phép đi qua không cần kiểm tra OTP
        $allowedRoutes = [
            'bm-admin/otp',
            'bm-admin/otp/form',
            'bm-admin/otp/check',
            'bm-admin/otp/resend',
            'bm-login',
            'bm-login/*',
            'bm-logout',
        ];

        foreach ($allowedRoutes as $allowed) {
            if ($request->is($allowed)) {
                return $next($request);
            }
        }

        // 4️⃣ Xử lý trường hợp ĐÃ ĐĂNG NHẬP ngoài Client nhưng CHƯA CÓ quyền OTP Admin
        $currentUserId = session('user_id'); 

        if ($currentUserId) {
            $user = BmUser::find($currentUserId);
            $userRole = $user->role->role_key ?? null;

            if (!in_array($userRole, ['administrator', 'editor', 'author'])) {
                return redirect(url('bm-login'))->with('error', 'Bạn không có quyền truy cập vùng quản trị.');
            }

            // Gán flag kích hoạt luồng OTP trước khi chuyển hướng sang trang nhập mã
            session()->put('otp_flow_active', true);

            if ($user) {
                // Thay đổi theo namespace chuẩn của project của bạn
                \BmContent\Plugins\Bm2FA\Services\OtpService::sendOtp($user, 'email-otp', false);
            }

            return redirect(url('bm-admin/otp'))->with('info', 'Vui lòng xác thực mã OTP để tiếp tục vào quản trị.');
        }

        // 5️⃣ CHỈ LOGOUT KHI KHÔNG CÓ CẢ SESSION LẪN COOKIE
        Session::forget(['otp_user_id', 'otp_verified', 'otp_flow_active']);
        return redirect(url('bm-login'))->with('error', 'Vui lòng đăng nhập để tiếp tục.');
    }
}