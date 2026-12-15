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
        return Cache::get('bm_core_update_data', [
            'has_update' => false
        ]);
    }

    /**
     * Hàm xử lý khi Cron Job kích hoạt
     */
    public static function handleCronCheckUpdate()
    {
        $currentVersion = get_core_version();
        $serverUrl      = 'https://bamaodev.com/bm-cms/core';

        try {
            $response = Http::timeout(10)->post("{$serverUrl}/check-core-update.php", [
                'version' => $currentVersion
            ]);

            if ($response->successful()) {
                // Lưu thông tin bản cập nhật vào Cache trong 2 ngày
                Cache::put('bm_core_update_data', $response->json(), now()->addDays(2));
            }
        } catch (\Exception $e) {
            // Log lỗi nếu cần
        }
    }
}