<?php
use BmAdmin\Modules\CronJobs\Models\CronJobsModel;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

if (!function_exists('bm_register_cron')) {
    /**
     * Đăng ký hoặc cập nhật một Cron Job vào hệ thống
     *
     * @param string $hook      Tên hook do_action để thực thi
     * @param string $title     Tên mô tả tác vụ
     * @param string $schedule  Mã chu kỳ (every_minute, hourly, daily, weekly, monthly)
     * @param string|null $plugin Tên plugin đăng ký (nếu có)
     * @return CronJobsModel|null
     */
    function bm_register_cron(string $hook, string $title, string $schedule = 'daily', ?string $plugin = null)
    {
        if (!bm_has_table('bm_crons')) {
            return null;
        }

        try {
            $schedules = CronJobsModel::$schedules;
            $intervalSec = $schedules[$schedule]['seconds'] ?? $schedules['daily']['seconds'];

            $cron = CronJobsModel::where('hook', $hook)->first();

            if ($cron) {
                // Chỉ cập nhật tên hoặc plugin nếu có thay đổi từ code (tùy chọn)
                $cron->update([
                    'title'  => $title,
                    'plugin' => $plugin,
                ]);
                return $cron;
            }

            // Tạo mới hoàn toàn nếu chưa có
            return CronJobsModel::create([
                'hook'         => $hook,
                'title'        => $title,
                'plugin'       => $plugin,
                'schedule'     => $schedule,
                'interval_sec' => $intervalSec,
            ]);
        } catch (\Throwable $e) {
            // Nếu bảng chưa sẵn sàng hoặc bị lỗi DB thì bỏ qua an toàn
            return null;
        }
    }
}

if (!function_exists('bm_update_cron_schedule')) {
    /**
     * Cập nhật chu kỳ chạy (schedule) cho một Cron Job đã tồn tại
     *
     * @param string $hook     Tên hook do_action
     * @param string $schedule Mã chu kỳ mới (every_minute, hourly, daily, weekly, monthly)
     * @return bool
     */
    function bm_update_cron_schedule(string $hook, string $schedule): bool
    {
        if (!bm_has_table('bm_crons')) {
            return false;
        }

        $cron = CronJobsModel::where('hook', $hook)->first();

        if (!$cron) {
            return false;
        }

        $schedules = CronJobsModel::$schedules;
        $intervalSec = $schedules[$schedule]['seconds'] ?? $schedules['daily']['seconds'];

        return (bool) $cron->update([
            'schedule'     => $schedule,
            'interval_sec' => $intervalSec,
        ]);
    }
}

if (!function_exists('bm_unregister_cron')) {
    /**
     * Hủy/Xóa một Cron Job khỏi hệ thống
     *
     * @param string $hook Tên hook do_action
     * @return bool
     */
    function bm_unregister_cron(string $hook): bool
    {
        if (!bm_has_table('bm_crons')) {
            return false;
        }

        $cron = CronJobsModel::where('hook', $hook)->first();

        if ($cron) {
            return (bool) $cron->delete();
        }

        return false;
    }
}