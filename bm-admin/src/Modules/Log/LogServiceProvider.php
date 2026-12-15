<?php
namespace BmAdmin\Modules\Log;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class LogServiceProvider extends ServiceProvider
{
    public function register()
    {
        // bind service, singleton nếu cần
        require_once __DIR__.'/Helpers/helpers.php';
    }

    public function boot()
    {
        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/Routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/Routes/api.php');

        // Load views
        $moduleName = strtolower(basename(__DIR__)); // Lấy tên thư mục module
        $this->loadViewsFrom(__DIR__ . '/Views', $moduleName);

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        app()->booted(function () {
            if (!is_admin()) return;
        });

        // 1. Đăng ký Cron Job dọn log tự động (chạy hàng ngày)
        if (function_exists('bm_register_cron')) {
            bm_register_cron(
                'bm_clean_old_admin_logs', 
                'Dọn dẹp nhật ký quản trị cũ (> 30 ngày)', 
                'daily', 
                'Log'
            );
        }

        // 2. Lắng nghe hook để thực thi xóa dữ liệu
        add_action('bm_clean_old_admin_logs', function () {
            \Illuminate\Support\Facades\DB::table('bm_admin_logs')
                ->where('created_at', '<', \Carbon\Carbon::now()->subDays(30))
                ->delete();
        });
    }
}
