<?php
namespace BmAdmin\Modules\UpdateCore\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class Admin {
    
    public static function init() {  
        // Đăng ký Cron Job chạy hàng ngày (daily)
        if (function_exists('bm_register_cron')) {
            bm_register_cron(
                'bm_check_core_update', 
                'Kiểm tra bản cập nhật Core hệ thống', 
                'daily', 
                'update-core'
            );
        }

        // Lắng nghe hook từ CronJob
        add_action('bm_check_core_update', [self::class, 'handleCronCheckUpdate']);
    }

    /**
     * Lấy dữ liệu update từ Cache ra sử dụng (Dùng cho Sidebar, Banner...)
     */
    public static function getUpdateInfo()
    {
        $info = Cache::get('bm_core_update_data');
        if (!is_array($info)) return ['has_update' => false];

        // Kết quả đã lưu có thể cũ hơn bản đang dùng, ví dụ sau khi chép mã bằng tay
        $info['has_update'] = !empty($info['has_update']) && version_compare((string) ($info['version'] ?? '0'), get_core_version(), '>');

        return $info;
    }

    /**
     * Hàm xử lý khi Cron Job kích hoạt
     */
    public static function handleCronCheckUpdate(): bool
    {
        try {
            $response = Http::timeout(10)->post('https://bamaodev.com/bm-cms/core/check-core-update.php', [
                'version' => get_core_version()
            ]);
            $info = $response->successful() ? $response->json() : null;

            // Trang báo lỗi hoặc trang chủ của máy chủ cũng có thể trả mã 200, nên phải đúng định dạng mới nhận
            if (is_array($info) && array_key_exists('has_update', $info)) {
                Cache::put('bm_core_update_data', $info + ['checked_at' => time()], now()->addDays(2));
                return true;
            }
        } catch (\Exception $e) {
            // Máy chủ cập nhật không phản hồi. Trang cập nhật sẽ báo là chưa kiểm tra được
        }

        return false;
    }
}