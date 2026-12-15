<?php
namespace BmContent\Plugins\Bm2FA\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
use BmContent\Plugins\Bm2FA\Models\OtpModel;

class OtpService
{
    /**
     * Gửi mã OTP cho người dùng
     * * @param mixed $user Đối tượng user
     * @param string $template Template email
     * @param bool $forceSend Bắt buộc gửi mới (xóa mã cũ bất kể còn hạn hay không)
     * @return bool Trả về true nếu có gửi mã mới, false nếu dùng lại mã cũ còn hạn
     */
    public static function sendOtp($user, $template = 'email-otp', $forceSend = false)
    {
        if (!$forceSend) {
            // Kiểm tra xem đã có mã OTP nào còn hạn (expires_at > hiện tại) hay chưa
            $hasValidOtp = OtpModel::where('identifier', $user->user_email)
                ->where('type', 'email')
                ->where('expires_at', '>', now())
                ->exists();

            // Nếu đã có mã hợp lệ, không cần gửi lại để tránh spam email
            if ($hasValidOtp) {
                return false; 
            }
        }

        // Xoá toàn bộ mã cũ (bao gồm mã hết hạn hoặc mã cũ khi nhấn "Gửi lại")
        OtpModel::where('identifier', $user->user_email)
            ->where('type', 'email')
            ->delete();

        // Tạo mã OTP ngẫu nhiên gồm 6 chữ số
        $otp = rand(100000, 999999);

        // Lưu hoặc cập nhật vào Database
        OtpModel::updateOrCreate(
            ['identifier' => $user->user_email, 'type' => 'email'],
            ['otp' => $otp, 'expires_at' => now()->addMinutes(2)]
        );

        // Chuẩn bị dữ liệu và gửi Email thông qua Helper của hệ thống
        $data = [
            'user_name' => $user->display_name,
            'otp_code' => $otp,
        ];
        sendEmailUsingTemplate($template, $user, $data);

        return true;
    }
}