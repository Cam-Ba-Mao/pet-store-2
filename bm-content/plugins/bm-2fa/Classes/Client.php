<?php
namespace BmContent\Plugins\Bm2FA\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class Client
{   
    public static function init() {
        add_filter('bm_is_user_logged_in_fully', [self::class, 'pluginCheckOtpForAdminBar'], 10, 2);   
    }

    /**
     * Thẩm định xem trạng thái đăng nhập của user đã hoàn tất (qua OTP) để hiển thị Admin Bar hay chưa
     * * @param bool $isLoginFully Trạng thái mặc định từ Core truyền qua
     * @param int|null $userId ID của user hiện tại
     * @return bool
     */
    public static function pluginCheckOtpForAdminBar($isLoginFully, $userId)
    {
        // Nếu Core đã xác định không đủ điều kiện login ngay từ đầu -> Giữ nguyên false
        if (!$isLoginFully) {
            return false;
        }

        // Nếu cấu hình Plugin OTP không bật -> Giữ nguyên trạng thái true của Core
        if ((int) get_option('otp_enabled', 1) !== 1) {
            return $isLoginFully;
        }

        // NẾU CÓ BẬT OTP: Kiểm tra xem session đã verify chưa
        $otpVerified = session('otp_verified') === true;

        // Nếu chưa verify OTP -> Trả về false (Không cho hiện Admin Bar)
        if (!$otpVerified) {
            return false;
        }

        return true;
    }
}
