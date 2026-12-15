<?php
namespace BmContent\Plugins\Bm2FA;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use BmAdmin\Core\Middleware\{
    AuthMiddleware,
    SetAdminLocaleMiddleware,
};

class PluginServiceProvider extends ServiceProvider
{
    public function boot()
    {
        
        $pluginName = strtolower(basename(__DIR__));

        // Load route file
        Route::middleware(['web', AuthMiddleware::class, SetAdminLocaleMiddleware::class])
            ->prefix('bm-admin')
            ->group(__DIR__ . '/routes/web.php');

        
        $this->loadTranslationsFrom(__DIR__ . '/lang', $pluginName);
        // Load views (sử dụng namespace "hello::")
        $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

        // Load migrations
        // $this->loadMigrationsFrom(__DIR__ . '/migrations');

        app()->booted(function () use ($pluginName) {
            $this->createFormTables();
        });

        // Khởi tạo Client được composer load tự động
        \BmContent\Plugins\Bm2FA\Classes\Client::init();

        if (is_admin()) {
            // 🔹 Init admin
            \BmContent\Plugins\Bm2FA\Classes\Admin::init();

            // 🔹 Only load hook when needed (performance)
            if(PAGENOW === $pluginName) {
                \BmContent\Plugins\Bm2FA\Classes\Hook::init();
            }
        }  
    }

    public function register()
    {
        $vendor = __DIR__ . '/vendor/autoload.php';
        if (file_exists($vendor)) {
            require_once $vendor;
        }
    }

    protected function createFormTables()
    {
        // 1. Tạo bảng lưu trữ OTP nếu chưa có
        if (!bm_has_table('bm_user_otps')) {
            DB::statement("
                CREATE TABLE `bm_user_otps` (
                    `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `identifier` varchar(255) NOT NULL,
                    `type` enum('email','sms') DEFAULT 'email',
                    `otp` varchar(10) NOT NULL,
                    `expires_at` datetime NOT NULL,
                    `created_at` datetime DEFAULT current_timestamp(),
                    `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    KEY `identifier` (`identifier`),
                    KEY `otp` (`otp`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
            ");
        }

        // 2. Tự động thêm Email Templates nếu bảng mẫu của hệ thống đã tồn tại
        if (bm_has_table('bm_email_templates')) {
            
            // Định nghĩa danh sách các template cần cài đặt cho plugin 2FA
            $templates = [
                [
                    'title'   => 'Gửi mã OTP',
                    'name'    => 'email-otp',
                    'subject' => '[[web_name]] Mã xác thực đăng nhập của bạn là [otp_code]',
                    'body'    => '<p>Chào&nbsp;<strong>[user_name],</strong></p><p>Bạn vừa yêu cầu đăng nhập vào hệ thống.</p><p><strong>Mã xác thực của bạn là: [otp_code]</strong></p><p>Mã xác thực sẽ hết hạn sau 2 phút. Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.</p><p>Nếu có bất kỳ thắc mắc nào, bạn vui lòng liên hệ với chúng tôi qua&nbsp;<a href="mailto:[email_admin]" title="[email_admin]">[email_admin]</a></p><p>Trân trọng,</p><p><strong>[link_web]</strong></p>',
                    'layout'  => 'default'
                ],
                [
                    'title'   => 'Gửi lại mã OTP',
                    'name'    => 'email-otp-resend',
                    'subject' => '[[web_name]] Mã xác thực mới: [otp_code]',
                    'body'    => '<p>Xin chào [user_name],</p><p>Bạn vừa yêu cầu mã OTP mới để xác thực đăng nhập.</p><p>Mã OTP của bạn là: <strong>[otp_code]</strong></p><p>Mã xác thực sẽ hết hạn sau 2 phút. Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.</p><p>Nếu có bất kỳ thắc mắc nào, bạn vui lòng liên hệ với chúng tôi qua&nbsp;<a href="mailto:[email_admin]" title="[email_admin]">[email_admin]</a></p><p>Trân trọng,</p><p><strong>[link_web]</strong></p>',
                    'layout'  => 'default'
                ]
            ];

            // Duyệt qua từng template để kiểm tra và chèn vào DB một cách an toàn
            foreach ($templates as $tmpl) {
                $exists = DB::table('bm_email_templates')->where('name', $tmpl['name'])->exists();
                
                if (!$exists) {
                    DB::table('bm_email_templates')->insert([
                        'title'      => $tmpl['title'],
                        'name'       => $tmpl['name'],
                        'subject'    => $tmpl['subject'],
                        'body'       => $tmpl['body'],
                        'layout'     => $tmpl['layout'],
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }
        }
    }
}
