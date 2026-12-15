<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use BmAdmin\Modules\CronJobs\Models\CronJobsModel;
use Illuminate\Support\Facades\Schedule;

// * * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Chạy mỗi phút để quét các Cron Job đến hạn trong Database
Schedule::call(function () {
    // Kiểm tra bảng bm_crons tồn tại trước khi Query để tránh lỗi khi chưa migrate
    if (bm_has_table('bm_crons')) {
        // Lấy tất cả task đến hạn và thực thi
        CronJobsModel::due()->get()->each(function ($cron) {
            $cron->execute();
        });
    }
})->everyMinute()->name('bm_system_cron_hook');