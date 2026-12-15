<?php
namespace BmAdmin\Modules\Dashboard\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Dashboard\Models\StatisticsVisitor;
use BmAdmin\Modules\Dashboard\Models\StatisticsVisit;
use Illuminate\Support\Facades\Log;

class Admin
{
    public static function init()
    {
        // 1. Đăng ký Cron Job vào hệ thống
        if (function_exists('bm_register_cron')) {
            bm_register_cron(
                'bm_dashboard_cleanup_stats_event',  // Hook name
                'Dọn dẹp nhật ký truy cập cũ',        // Tên tác vụ
                'daily',                              // Chu kỳ chạy hàng ngày
                'dashboard'                           // Tên module
            );
        }

        // 2. Móc action xử lý
        add_action('bm_dashboard_cleanup_stats_event', [self::class, 'handleCleanupStats']);
    }
    
    public static function handleCleanupStats()
    {
        try {
            // Lấy mốc ngày cách đây 180 ngày dưới dạng Carbon instance
            $cutoffDate = now()->subDays(180)->toDateString(); // Chuỗi 'Y-m-d'

            // 1. Dọn dẹp khách truy cập cũ hơn 180 ngày
            StatisticsVisitor::whereNotNull('last_visit_at')
                ->where('last_visit_at', '<', now()->subDays(180)->toDateTimeString())
                ->delete();

            // 2. Dọn dẹp thống kê ngày (Sử dụng whereDate để ép MySQL so sánh chuẩn kiểu DATE)
            StatisticsVisit::whereNotNull('date')
                ->whereDate('date', '<', $cutoffDate)
                ->delete();

            Log::info("Dọn dẹp thống kê truy cập thành công.");
        } catch (\Exception $e) {
            Log::error("Lỗi dọn dẹp thống kê: " . $e->getMessage());
        }
    }
}