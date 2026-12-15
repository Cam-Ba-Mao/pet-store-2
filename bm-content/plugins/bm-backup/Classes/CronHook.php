<?php
namespace BmContent\Plugins\BmBackup\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmBackup\Services\BackupService;

class CronHook
{
    public static function init()
    {
        // Móc hàm xử lý vào Hook riêng vừa đăng ký
        add_action('bm_backup_cron_event', [self::class, 'handleScheduledBackup']);
    }

    /**
     * Hàm thực thi tiến trình sao lưu khi Cron đến hạn
     */
    public static function handleScheduledBackup()
    {
        // Chạy tiến trình sao lưu tự động (sử dụng cài đặt trong Database)
        BackupService::createBackup([], true);
    }
}