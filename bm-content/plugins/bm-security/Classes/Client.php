<?php
namespace BmContent\Plugins\BmSecurity\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\RateLimiter;
use BmContent\Plugins\BmSecurity\Models\SecurityLogModel;
use BmContent\Plugins\BmSecurity\Models\BlockedIpModel;

class Client {

    public static function init() { 
        // 1. Lắng nghe sự kiện đăng nhập thất bại từ Core
        add_action('bm_login_failed', [self::class, 'onLoginFailed'], 10, 4);

        // 2. Lắng nghe Filter khi đăng nhập thành công
        add_filter('bm_after_login_response', [self::class, 'onLoginSuccess'], 10, 3);
    }

    /**
     * Tự động chạy khi đăng nhập thất bại
     */
    public static function onLoginFailed($ip, $username, $request, $eventType = 'login_failed')
    {
        // Ghi log
        SecurityLogModel::create([
            'event_type' => $eventType,
            'url'        => $request->fullUrl(),
            'ip_address' => $ip,
            'user_agent' => substr($request->header('User-Agent', ''), 0, 500),
            'details'    => 'Tài khoản thử nghiệm: ' . $username,
        ]);

        $maxRetries  = (int) get_option('bm_security_max_retries', 5);
        $lockoutMins = (int) get_option('bm_security_lockout_time', 60);

        $key = 'login-failed:' . $ip;
        
        // Tăng số lần thử sai
        $hits = RateLimiter::hit($key, 900); // Lưu đếm sai trong 15 phút

        // Nếu số lần nhập sai đạt hoặc vượt ngưỡng cấu hình -> Khóa IP ngay lập tức
        if ($hits >= $maxRetries) {
            BlockedIpModel::updateOrCreate(
                ['ip_address' => $ip],
                [
                    'reason'        => 'Tự động cấm: Đăng nhập sai ' . $hits . '/' . $maxRetries . ' lần',
                    'blocked_until' => now()->addMinutes($lockoutMins),
                ]
            );
            RateLimiter::clear($key); // Reset đếm sau khi đã khóa
        }
    }

    /**
     * Tự động chạy khi đăng nhập thành công
     */
    public static function onLoginSuccess($response, $user, $isAjax)
    {
        $ip = request()->ip();

        // Xóa bộ đếm sai
        RateLimiter::clear('login-failed:' . $ip);

        // Lấy tên đăng nhập dựa theo đúng cột user_login
        $username = $user->user_login ?? $user->user_email ?? 'N/A';

        // Ghi nhật ký thành công
        SecurityLogModel::create([
            'event_type' => 'login_success',
            'url'        => request()->fullUrl(),
            'ip_address' => $ip,
            'user_agent' => substr(request()->header('User-Agent', ''), 0, 500),
            'details'    => 'Đăng nhập thành công: ' . $username,
        ]);

        return $response;
    }
}