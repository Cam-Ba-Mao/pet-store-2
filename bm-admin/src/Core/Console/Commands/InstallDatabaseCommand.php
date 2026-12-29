<?php
namespace BmAdmin\Core\Console\Commands;

use BmAdmin\Core\Services\DatabaseUpgrade;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class InstallDatabaseCommand extends Command
{
    /**
     * Tên lệnh Artisan: php artisan bm:install-db
     */
    protected $signature = 'bm:install-db
        {--force : Bỏ qua cảnh báo chạy đè}
        {--admin-user= : Tên đăng nhập quản trị}
        {--admin-email= : Email quản trị}
        {--admin-pass= : Mật khẩu quản trị, để trống thì tự sinh}';

    protected string $adminEmail = '';

    protected $description = 'Khởi tạo cấu trúc Database chuẩn cho hệ thống BmAdmin';

    public function handle()
    {
        $this->info('Đang khởi tạo các bảng CSDL...');

        $isNew = !Schema::hasTable('bm_permissions');

        // Tắt kiểm tra khóa ngoại tạm thời để tránh xung đột thứ tự bảng
        Schema::disableForeignKeyConstraints();

        try {
            $this->createUsersTable();          // Bảng Users
            $this->createSidebarsTable();       // Bảng Sidebar
            $this->createOptionsTable();        // Bảng Options & SMTP (Mới bổ sung)
            $this->createMenusTable();          // Bảng Menus (Mới bổ sung)
            $this->createPagesTable();          // Bảng Page & PageMeta
            $this->createPostsTable();          // Bảng Post, PostMeta, Categories, Tags
            $this->createCommentsTable();       // Bảng Comments
            $this->createEmailTemplatesTable(); // Bảng Email Templates
            $this->createCronJobsTable();       // Bảng Cron
            $this->createLogsTable();           // Bảng Logs
            $this->createDashboardTables();     // Bảng Thống kê

            // Website mới cần quyền mặc định cho author và contributor. Website đang chạy thì giữ quyền đang có
            if ($isNew) {
                DatabaseUpgrade::seedAuthorRoles();
            }
            DatabaseUpgrade::run();             // Lịch sử bản sửa và quyền xuất bản

            $this->info('===> Cài đặt CSDL hoàn tất thành công!');
        } catch (\Throwable $e) {$this->error('Lỗi khởi tạo CSDL: ' . $e->getMessage());
        } finally {
            // Bật lại kiểm tra khóa ngoại
            Schema::enableForeignKeyConstraints();
        }

        return Command::SUCCESS;
    }

    /** Tài khoản quản trị đầu tiên. Mỗi website có mật khẩu riêng, không có tài khoản cài sẵn */
    protected function createAdministrator(): void
    {
        $ask = fn (string $option, string $question, string $default) => $this->option($option)
            ?: ($this->input->isInteractive() ? $this->ask($question, $default) : $default);

        $login = $ask('admin-user', 'Tên đăng nhập quản trị', 'admin');
        $email = $ask('admin-email', 'Email quản trị', 'admin@example.com');
        $password = $this->option('admin-pass') ?: Str::password(16);

        DB::table('bm_users')->insert([
            'user_login' => $login,
            'user_pass' => Hash::make($password),
            'user_email' => $email,
            'display_name' => $login,
            'user_status' => 'active',
            'role_key' => 'administrator',
            'user_registered' => now(),
        ]);

        $this->adminEmail = $email;
        $this->warn("Tài khoản quản trị: {$login}");
        if (!$this->option('admin-pass')) {
            $this->warn("Mật khẩu: {$password}");
            $this->warn('Hãy lưu lại ngay, mật khẩu này chỉ hiện một lần.');
        }
    }

    protected function createUsersTable()
    {
        if (!Schema::hasTable('bm_roles')) {
            $sql = <<<SQL
                CREATE TABLE `bm_roles` (
                    `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `role_key` varchar(50) NOT NULL,
                    `role_name` varchar(100) NOT NULL,
                    `is_default` tinyint(1) NOT NULL DEFAULT 0,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `role_key` (`role_key`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);

            if (DB::table('bm_roles')->count() === 0) {
                DB::table('bm_roles')->insert([
                    ['role_key' => 'administrator', 'role_name' => 'Quản trị viên', 'is_default' => 1],
                    ['role_key' => 'editor', 'role_name' => 'Biên tập viên', 'is_default' => 1],
                    ['role_key' => 'author', 'role_name' => 'Tác giả', 'is_default' => 1],
                    ['role_key' => 'contributor', 'role_name' => 'Cộng tác viên', 'is_default' => 1],
                    ['role_key' => 'subscriber', 'role_name' => 'Thành viên đăng ký', 'is_default' => 1],
                ]);
            }

            $this->line(' - Đã tạo bảng: bm_roles');
        }

        if (!Schema::hasTable('bm_users')) {
            $sql = <<<SQL
                CREATE TABLE `bm_users` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_login` varchar(50) NOT NULL,
                    `user_pass` varchar(255) NOT NULL,
                    `user_email` varchar(255) NOT NULL,
                    `display_name` varchar(250) NOT NULL,
                    `phone` varchar(20) DEFAULT NULL,
                    `user_status` varchar(255) NOT NULL,
                    `role_key` varchar(50) NOT NULL DEFAULT 'subscriber',
                    `user_registered` timestamp NULL DEFAULT NULL,
                    `last_login` timestamp NULL DEFAULT NULL,
                    `google_id` varchar(50) DEFAULT NULL,
                    `zalo_id` varchar(50) DEFAULT NULL,
                    `avatar` varchar(255) DEFAULT NULL,
                    `remember_token` varchar(255) DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `user_login` (`user_login`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);

            if (DB::table('bm_users')->count() === 0) {
                $this->createAdministrator();
            }
            $this->line(' - Đã tạo bảng: bm_users');
        }

        if (!Schema::hasTable('bm_user_meta')) {
            $sql = <<<SQL
                CREATE TABLE `bm_user_meta` (
                    `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` bigint(20) UNSIGNED NOT NULL,
                    `meta_key` varchar(255) NOT NULL,
                    `meta_value` text DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `user_id` (`user_id`),
                    KEY `meta_key` (`meta_key`),
                    CONSTRAINT `bm_user_meta_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `bm_users` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);
            $this->line(' - Đã tạo bảng: bm_user_meta');
        }

        if (!Schema::hasTable('bm_permissions')) {
            $sql = <<<SQL
                CREATE TABLE `bm_permissions` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `role_key` varchar(50) NOT NULL,
                    `module` varchar(100) NOT NULL,
                    `action` varchar(50) NOT NULL,
                    `allowed` tinyint(1) DEFAULT 0,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY unique_permission (`role_key`, `module`, `action`),
                    CONSTRAINT `bm_permissions_role_key_foreign` FOREIGN KEY (`role_key`) REFERENCES `bm_roles` (`role_key`) ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);

            if (DB::table('bm_permissions')->count() === 0) {
                DB::table('bm_permissions')->insert([
                    ['id' => 106, 'role_key' => 'administrator', 'module' => 'page', 'action' => 'index', 'allowed' => 1],
                    ['id' => 107, 'role_key' => 'administrator', 'module' => 'page', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 108, 'role_key' => 'administrator', 'module' => 'page', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 356, 'role_key' => 'editor', 'module' => 'post', 'action' => 'index', 'allowed' => 1],
                    ['id' => 357, 'role_key' => 'editor', 'module' => 'post', 'action' => 'create', 'allowed' => 1],
                    ['id' => 358, 'role_key' => 'editor', 'module' => 'post', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 359, 'role_key' => 'editor', 'module' => 'post', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 360, 'role_key' => 'editor', 'module' => 'post_category', 'action' => 'index', 'allowed' => 1],
                    ['id' => 361, 'role_key' => 'editor', 'module' => 'post_category', 'action' => 'create', 'allowed' => 1],
                    ['id' => 362, 'role_key' => 'editor', 'module' => 'post_category', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 363, 'role_key' => 'editor', 'module' => 'post_category', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 364, 'role_key' => 'editor', 'module' => 'post_tag', 'action' => 'index', 'allowed' => 1],
                    ['id' => 365, 'role_key' => 'editor', 'module' => 'post_tag', 'action' => 'create', 'allowed' => 1],
                    ['id' => 366, 'role_key' => 'editor', 'module' => 'post_tag', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 367, 'role_key' => 'editor', 'module' => 'post_tag', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 368, 'role_key' => 'editor', 'module' => 'page', 'action' => 'index', 'allowed' => 1],
                    ['id' => 369, 'role_key' => 'editor', 'module' => 'page', 'action' => 'create', 'allowed' => 1],
                    ['id' => 370, 'role_key' => 'editor', 'module' => 'page', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 371, 'role_key' => 'editor', 'module' => 'page', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 372, 'role_key' => 'editor', 'module' => 'comment', 'action' => 'index', 'allowed' => 1],
                    ['id' => 373, 'role_key' => 'editor', 'module' => 'comment', 'action' => 'create', 'allowed' => 1],
                    ['id' => 374, 'role_key' => 'editor', 'module' => 'comment', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 375, 'role_key' => 'editor', 'module' => 'comment', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 376, 'role_key' => 'editor', 'module' => 'product', 'action' => 'index', 'allowed' => 1],
                    ['id' => 377, 'role_key' => 'editor', 'module' => 'product', 'action' => 'create', 'allowed' => 1],
                    ['id' => 378, 'role_key' => 'editor', 'module' => 'product', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 379, 'role_key' => 'editor', 'module' => 'product', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 380, 'role_key' => 'editor', 'module' => 'product_category', 'action' => 'index', 'allowed' => 1],
                    ['id' => 381, 'role_key' => 'editor', 'module' => 'product_category', 'action' => 'create', 'allowed' => 1],
                    ['id' => 382, 'role_key' => 'editor', 'module' => 'product_category', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 383, 'role_key' => 'editor', 'module' => 'product_category', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 384, 'role_key' => 'editor', 'module' => 'product_attributes', 'action' => 'index', 'allowed' => 1],
                    ['id' => 385, 'role_key' => 'editor', 'module' => 'product_attributes', 'action' => 'create', 'allowed' => 1],
                    ['id' => 386, 'role_key' => 'editor', 'module' => 'product_attributes', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 387, 'role_key' => 'editor', 'module' => 'product_attributes', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 388, 'role_key' => 'editor', 'module' => 'product_attribute_value', 'action' => 'index', 'allowed' => 1],
                    ['id' => 389, 'role_key' => 'editor', 'module' => 'product_attribute_value', 'action' => 'create', 'allowed' => 1],
                    ['id' => 390, 'role_key' => 'editor', 'module' => 'product_attribute_value', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 391, 'role_key' => 'editor', 'module' => 'product_attribute_value', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 392, 'role_key' => 'editor', 'module' => 'coupon', 'action' => 'index', 'allowed' => 1],
                    ['id' => 393, 'role_key' => 'editor', 'module' => 'coupon', 'action' => 'create', 'allowed' => 1],
                    ['id' => 394, 'role_key' => 'editor', 'module' => 'coupon', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 395, 'role_key' => 'editor', 'module' => 'coupon', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 396, 'role_key' => 'editor', 'module' => 'payment-method', 'action' => 'index', 'allowed' => 1],
                    ['id' => 397, 'role_key' => 'editor', 'module' => 'payment-method', 'action' => 'create', 'allowed' => 1],
                    ['id' => 398, 'role_key' => 'editor', 'module' => 'payment-method', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 399, 'role_key' => 'editor', 'module' => 'payment-method', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 400, 'role_key' => 'editor', 'module' => 'order', 'action' => 'index', 'allowed' => 1],
                    ['id' => 401, 'role_key' => 'editor', 'module' => 'order', 'action' => 'create', 'allowed' => 1],
                    ['id' => 402, 'role_key' => 'editor', 'module' => 'order', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 403, 'role_key' => 'editor', 'module' => 'order', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 404, 'role_key' => 'editor', 'module' => 'media', 'action' => 'index', 'allowed' => 1],
                    ['id' => 405, 'role_key' => 'editor', 'module' => 'media', 'action' => 'create', 'allowed' => 1],
                    ['id' => 406, 'role_key' => 'editor', 'module' => 'media', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 407, 'role_key' => 'editor', 'module' => 'media', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 408, 'role_key' => 'editor', 'module' => 'theme', 'action' => 'index', 'allowed' => 1],
                    ['id' => 409, 'role_key' => 'editor', 'module' => 'theme', 'action' => 'create', 'allowed' => 1],
                    ['id' => 410, 'role_key' => 'editor', 'module' => 'theme', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 411, 'role_key' => 'editor', 'module' => 'theme', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 412, 'role_key' => 'editor', 'module' => 'menu', 'action' => 'index', 'allowed' => 1],
                    ['id' => 413, 'role_key' => 'editor', 'module' => 'menu', 'action' => 'create', 'allowed' => 1],
                    ['id' => 414, 'role_key' => 'editor', 'module' => 'menu', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 415, 'role_key' => 'editor', 'module' => 'menu', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 416, 'role_key' => 'editor', 'module' => 'plugin', 'action' => 'index', 'allowed' => 1],
                    ['id' => 417, 'role_key' => 'editor', 'module' => 'seo', 'action' => 'index', 'allowed' => 1],
                    ['id' => 418, 'role_key' => 'editor', 'module' => 'seo', 'action' => 'create', 'allowed' => 1],
                    ['id' => 419, 'role_key' => 'editor', 'module' => 'seo', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 420, 'role_key' => 'editor', 'module' => 'seo', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 421, 'role_key' => 'editor', 'module' => 'sitemap', 'action' => 'index', 'allowed' => 1],
                    ['id' => 422, 'role_key' => 'editor', 'module' => 'sitemap', 'action' => 'create', 'allowed' => 1],
                    ['id' => 423, 'role_key' => 'editor', 'module' => 'sitemap', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 424, 'role_key' => 'editor', 'module' => 'sitemap', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 425, 'role_key' => 'editor', 'module' => 'redirect', 'action' => 'index', 'allowed' => 1],
                    ['id' => 426, 'role_key' => 'editor', 'module' => 'redirect', 'action' => 'create', 'allowed' => 1],
                    ['id' => 427, 'role_key' => 'editor', 'module' => 'redirect', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 428, 'role_key' => 'editor', 'module' => 'redirect', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 429, 'role_key' => 'editor', 'module' => 'email-template', 'action' => 'index', 'allowed' => 1],
                    ['id' => 430, 'role_key' => 'editor', 'module' => 'email-template', 'action' => 'create', 'allowed' => 1],
                    ['id' => 431, 'role_key' => 'editor', 'module' => 'email-template', 'action' => 'edit', 'allowed' => 1],
                    ['id' => 432, 'role_key' => 'editor', 'module' => 'email-template', 'action' => 'delete', 'allowed' => 1],
                    ['id' => 433, 'role_key' => 'editor', 'module' => 'options', 'action' => 'index', 'allowed' => 1],
                    ['id' => 434, 'role_key' => 'editor', 'module' => 'options', 'action' => 'reading', 'allowed' => 1],
                    ['id' => 435, 'role_key' => 'editor', 'module' => 'options', 'action' => 'post', 'allowed' => 1],
                    ['id' => 436, 'role_key' => 'editor', 'module' => 'options', 'action' => 'comment', 'allowed' => 1],
                    ['id' => 437, 'role_key' => 'editor', 'module' => 'options', 'action' => 'product', 'allowed' => 1],
                    ['id' => 438, 'role_key' => 'editor', 'module' => 'polylang', 'action' => 'index', 'allowed' => 1],
                ]);
            }

            $this->line(' - Đã tạo bảng: bm_permissions');
        }
    }

    protected function createSidebarsTable()
    {
        if (!Schema::hasTable('bm_sidebars')) {
            $sql = <<<SQL
                CREATE TABLE `bm_sidebars` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
                    `title` varchar(255) NOT NULL,
                    `title_en` varchar(255) DEFAULT NULL,
                    `route` varchar(255) NOT NULL,
                    `icon` varchar(255) DEFAULT NULL,
                    `menu_order` int(11) NOT NULL DEFAULT 0,
                    `active` tinyint(1) NOT NULL DEFAULT 1,
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `menus_parent_id_foreign` (`parent_id`),
                    CONSTRAINT `menus_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `bm_sidebars` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);

            // Chèn dữ liệu mẫu
            DB::table('bm_sidebars')->insert([
                // 1. Bảng tin (Parent) & các submenu
                ['id' => 1, 'parent_id' => null, 'title' => 'Bảng tin', 'title_en' => 'Dashboard', 'route' => '/', 'icon' => 'fa-solid fa-gauge-high', 'menu_order' => 1, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 26, 'parent_id' => 1, 'title' => 'Tổng quan', 'title_en' => 'Home', 'route' => '/', 'icon' => null, 'menu_order' => 1, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 27, 'parent_id' => 1, 'title' => 'Cập nhập', 'title_en' => 'Update', 'route' => 'update-core', 'icon' => null, 'menu_order' => 2, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],

                // 2. Bài viết (Parent) & các submenu
                ['id' => 15, 'parent_id' => null, 'title' => 'Bài viết', 'title_en' => 'Posts', 'route' => 'post', 'icon' => 'fa-solid fa-thumb-tack', 'menu_order' => 2, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 19, 'parent_id' => 15, 'title' => 'Tất cả bài viết', 'title_en' => 'All Posts', 'route' => 'post', 'icon' => '', 'menu_order' => 1, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 20, 'parent_id' => 15, 'title' => 'Thêm mới', 'title_en' => 'Add Post', 'route' => 'post/create', 'icon' => '', 'menu_order' => 2, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 18, 'parent_id' => 15, 'title' => 'Danh mục', 'title_en' => 'Categories', 'route' => 'post/category', 'icon' => '', 'menu_order' => 3, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 23, 'parent_id' => 15, 'title' => 'Thẻ', 'title_en' => 'Tags', 'route' => 'post/tag', 'icon' => '', 'menu_order' => 4, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],

                // 3. Trang (Parent) & các submenu
                ['id' => 3, 'parent_id' => null, 'title' => 'Trang', 'title_en' => 'Pages', 'route' => 'page', 'icon' => 'fa-solid fa-file', 'menu_order' => 3, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 4, 'parent_id' => 3, 'title' => 'Tất cả các Trang', 'title_en' => 'All Pages', 'route' => 'page', 'icon' => '', 'menu_order' => 1, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 5, 'parent_id' => 3, 'title' => 'Thêm mới', 'title_en' => 'Add Page', 'route' => 'page/create', 'icon' => '', 'menu_order' => 2, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],

                // 4. Bình luận (Parent)
                ['id' => 24, 'parent_id' => null, 'title' => 'Bình luận', 'title_en' => 'Comments', 'route' => 'comment', 'icon' => 'fa-solid fa-comment-dots', 'menu_order' => 4, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],

                // 5. Media (Parent)
                ['id' => 2, 'parent_id' => null, 'title' => 'Media', 'title_en' => 'Media', 'route' => 'media', 'icon' => 'fa-solid fa-camera', 'menu_order' => 5, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],

                // 6. Giao diện (Parent) & các submenu
                ['id' => 13, 'parent_id' => null, 'title' => 'Giao diện', 'title_en' => 'Appearance', 'route' => 'themes', 'icon' => 'fa-solid fa-paintbrush', 'menu_order' => 6, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 16, 'parent_id' => 13, 'title' => 'Menus', 'title_en' => 'Menus', 'route' => 'menus', 'icon' => null, 'menu_order' => 1, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 14, 'parent_id' => 13, 'title' => 'Giao diện', 'title_en' => 'Themes', 'route' => 'themes', 'icon' => 'fa-solid fa-paintbrush', 'menu_order' => 2, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],

                // 7. Plugins (Parent)
                ['id' => 17, 'parent_id' => null, 'title' => 'Plugins', 'title_en' => 'Plugins', 'route' => 'plugins', 'icon' => 'fa-solid fa-plug', 'menu_order' => 7, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],

                // 8. Thành viên (Parent) & các submenu
                ['id' => 9, 'parent_id' => null, 'title' => 'Thành viên', 'title_en' => 'Users', 'route' => 'user', 'icon' => 'fa-solid fa-user', 'menu_order' => 8, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 10, 'parent_id' => 9, 'title' => 'Tất cả người dùng', 'title_en' => 'All Users', 'route' => 'user', 'icon' => '', 'menu_order' => 1, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 11, 'parent_id' => 9, 'title' => 'Thêm mới', 'title_en' => 'Add User', 'route' => 'user/create', 'icon' => '', 'menu_order' => 2, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 12, 'parent_id' => 9, 'title' => 'Hồ sơ', 'title_en' => 'Profile', 'route' => 'profile', 'icon' => '', 'menu_order' => 3, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],

                // 9. Cài đặt (Parent) & các submenu
                ['id' => 6, 'parent_id' => null, 'title' => 'Cài đặt', 'title_en' => 'Settings', 'route' => 'options', 'icon' => 'fa-solid fa-cog', 'menu_order' => 9, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 7, 'parent_id' => 6, 'title' => 'Tổng quan', 'title_en' => 'General', 'route' => 'options', 'icon' => '', 'menu_order' => 1, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 8, 'parent_id' => 6, 'title' => 'Đọc', 'title_en' => 'Reading', 'route' => 'options/reading', 'icon' => '', 'menu_order' => 2, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 28, 'parent_id' => 6, 'title' => 'Bài viết', 'title_en' => 'Post', 'route' => 'options/post', 'icon' => '', 'menu_order' => 3, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 25, 'parent_id' => 6, 'title' => 'Bình luận', 'title_en' => 'Comments', 'route' => 'options/comment', 'icon' => '', 'menu_order' => 4, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['id' => 21, 'parent_id' => 6, 'title' => 'SMTP', 'title_en' => null, 'route' => 'options/smtp', 'icon' => '', 'menu_order' => 5, 'active' => 1, 'created_at' => now(), 'updated_at' => now()],

                // Khác
                ['id' => 22, 'parent_id' => null, 'title' => 'Mẫu thư', 'title_en' => 'Email Template', 'route' => 'email-template', 'icon' => 'fa-solid fa-envelope', 'menu_order' => 10, 'active' => 0, 'created_at' => now(), 'updated_at' => now()],
            ]);

            $this->line(' - Đã tạo bảng: bm_sidebars');
        }
    }

    protected function createOptionsTable()
    {
        if (!Schema::hasTable('bm_options')) {
            $sql = <<<SQL
                CREATE TABLE `bm_options` (
                    `option_id` int(11) NOT NULL AUTO_INCREMENT,
                    `option_name` varchar(191) NOT NULL,
                    `option_value` longtext NOT NULL,
                    `autoload` enum('yes','no') DEFAULT 'no',
                    PRIMARY KEY (`option_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_options');

            $protectPass = Str::random(12);
            $this->warn("Mật khẩu bảo vệ trang đăng nhập: {$protectPass} (đổi hoặc bỏ trong Cài đặt)");

            DB::table('bm_options')->insert([
                ['option_id' => 1, 'option_name' => 'blogname', 'option_value' => 'NovaTech', 'autoload' => 'yes'],
                ['option_id' => 2, 'option_name' => 'blogdescription', 'option_value' => 'Giải pháp công nghệ đột phá cho tương lai', 'autoload' => 'yes'],
                ['option_id' => 3, 'option_name' => 'favicon', 'option_value' => 'favicon.png', 'autoload' => 'yes'],
                ['option_id' => 4, 'option_name' => 'siteurl', 'option_value' => 'https://dev.novatech.com/', 'autoload' => 'yes'],
                ['option_id' => 5, 'option_name' => 'admin_email', 'option_value' => $this->adminEmail, 'autoload' => 'yes'],
                ['option_id' => 6, 'option_name' => 'users_can_register', 'option_value' => '0', 'autoload' => 'yes'],
                ['option_id' => 7, 'option_name' => 'default_role', 'option_value' => 'subscriber', 'autoload' => 'yes'],
                ['option_id' => 8, 'option_name' => 'bm_lang_admin', 'option_value' => 'vi', 'autoload' => 'yes'],
                ['option_id' => 9, 'option_name' => 'logo', 'option_value' => 'logo.png', 'autoload' => 'yes'],
                ['option_id' => 10, 'option_name' => 'blog_public', 'option_value' => '0', 'autoload' => 'yes'],
                ['option_id' => 11, 'option_name' => 'protect_pass', 'option_value' => $protectPass, 'autoload' => 'yes'],
                ['option_id' => 12, 'option_name' => 'maintenance', 'option_value' => '0', 'autoload' => 'yes'],
                ['option_id' => 13, 'option_name' => 'maintenance_pass', 'option_value' => Str::random(12), 'autoload' => 'yes'],
                ['option_id' => 14, 'option_name' => 'show_on_front', 'option_value' => 'page', 'autoload' => 'yes'],
                ['option_id' => 15, 'option_name' => 'page_on_front', 'option_value' => '1', 'autoload' => 'yes'],
                ['option_id' => 16, 'option_name' => 'posts_per_page', 'option_value' => '300', 'autoload' => 'yes'],
                ['option_id' => 17, 'option_name' => 'n_related', 'option_value' => '10', 'autoload' => 'yes'],
                ['option_id' => 18, 'option_name' => 'folder_upload', 'option_value' => 'none', 'autoload' => 'yes'],
                ['option_id' => 19, 'option_name' => 'pic_nophoto', 'option_value' => 'no-thumbnail.png', 'autoload' => 'yes'],
                ['option_id' => 20, 'option_name' => 'category_default', 'option_value' => '1', 'autoload' => 'yes'],
                ['option_id' => 21, 'option_name' => 'category_base', 'option_value' => '', 'autoload' => 'yes'],
                ['option_id' => 22, 'option_name' => 'strip_category_base_active', 'option_value' => '0', 'autoload' => 'yes'],
                ['option_id' => 23, 'option_name' => 'post_slug', 'option_value' => '', 'autoload' => 'yes'],
                ['option_id' => 24, 'option_name' => 'permalink_structure', 'option_value' => '%category%/%postname%/', 'autoload' => 'yes'],
                ['option_id' => 25, 'option_name' => 'comment_enabled', 'option_value' => '1', 'autoload' => 'yes'],
                ['option_id' => 26, 'option_name' => 'comment_per_page', 'option_value' => '5', 'autoload' => 'yes'],
                ['option_id' => 27, 'option_name' => 'avatar_width', 'option_value' => '40', 'autoload' => 'yes'],
                ['option_id' => 28, 'option_name' => 'avatar_height', 'option_value' => '40', 'autoload' => 'yes'],
                ['option_id' => 29, 'option_name' => 'avatar_type', 'option_value' => '1', 'autoload' => 'yes'],
                ['option_id' => 30, 'option_name' => 'comment_send_email', 'option_value' => '0', 'autoload' => 'yes'],
                ['option_id' => 31, 'option_name' => 'avatar_qtv', 'option_value' => '', 'autoload' => 'yes'],
                ['option_id' => 32, 'option_name' => 'comment_limit', 'option_value' => '10', 'autoload' => 'yes'],
                ['option_id' => 33, 'option_name' => 'blacklist_ips', 'option_value' => '', 'autoload' => 'yes'],
                ['option_id' => 34, 'option_name' => 'active_theme', 'option_value' => 'demo', 'autoload' => 'yes'],
                ['option_id' => 35, 'option_name' => 'active_plugins', 'option_value' => '', 'autoload' => 'yes'],
            ]);
        }

        if (!Schema::hasTable('bm_smtp')) {
            $sql = <<<SQL
                CREATE TABLE `bm_smtp` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `smtp_host` varchar(255) DEFAULT NULL,
                    `protocol` varchar(10) DEFAULT NULL,
                    `encryption` varchar(10) DEFAULT NULL,
                    `smtp_port` int(11) DEFAULT NULL,
                    `smtp_user` varchar(255) DEFAULT NULL,
                    `smtp_pass` text DEFAULT NULL,
                    `smtp_name` varchar(255) DEFAULT NULL,
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);

            $this->line(' - Đã tạo bảng: bm_smtp');
        }
    }

    protected function createMenusTable()
    {
        if (!Schema::hasTable('bm_menus')) {
            $sql = <<<SQL
                CREATE TABLE `bm_menus` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `title` varchar(255) NOT NULL,
                    `type` varchar(50) NOT NULL DEFAULT 'custom',
                    `object_id` bigint(20) UNSIGNED DEFAULT NULL,
                    `icon` varchar(255) DEFAULT NULL,
                    `class` varchar(255) DEFAULT NULL,
                    `target` varchar(50) DEFAULT NULL,
                    `attr_title` varchar(255) DEFAULT NULL,
                    `rel` varchar(255) DEFAULT NULL,
                    `description` varchar(1000) DEFAULT NULL,
                    `slug` varchar(255) DEFAULT NULL,
                    `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
                    `menu_order` int(11) DEFAULT 0,
                    `active` tinyint(1) DEFAULT 1,
                    `location` varchar(50) DEFAULT NULL,
                    `lang` varchar(10) DEFAULT 'vi',
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `fk_bm_menus_parent` (`parent_id`),
                    CONSTRAINT `fk_bm_menus_parent` FOREIGN KEY (`parent_id`) REFERENCES `bm_menus` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_menus');
        }
    }

    protected function createPagesTable()
    {
        if (!Schema::hasTable('bm_pages')) {
            $sql = <<<SQL
                CREATE TABLE `bm_pages` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` bigint(20) UNSIGNED DEFAULT NULL,
                    `title` varchar(255) NOT NULL,
                    `slug` varchar(255) NOT NULL,
                    `content` text DEFAULT NULL,
                    `excerpt` text DEFAULT NULL,
                    `thumbnail` varchar(255) DEFAULT NULL,
                    `status` enum('draft','pending','publish','trash') DEFAULT 'draft',
                    `post_password` varchar(255) DEFAULT NULL,
                    `template` varchar(255) NOT NULL DEFAULT 'default',
                    `parent_id` bigint(20) UNSIGNED DEFAULT 0,
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `bm_pages_slug_unique` (`slug`),
                    KEY `parent_id_index` (`parent_id`),
                    KEY `fk_pages_user` (`user_id`),
                    CONSTRAINT `fk_pages_user` FOREIGN KEY (`user_id`) REFERENCES `bm_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_pages');
        }

        // Chèn Trang mặc định
        // Chỉ insert nếu bảng chưa có bất kỳ bản ghi nào
        if (DB::table('bm_pages')->count() === 0) {
            DB::table('bm_pages')->insert([
                [
                    'id'          => 1,
                    'user_id'     => 1,
                    'title'       => 'Trang chủ',
                    'slug'        => 'trang-chu',
                    'content'     => null,
                    'excerpt'     => null,
                    'thumbnail'   => null,
                    'status'      => 'publish',
                    'post_password' => null,
                    'template'    => 'page-templates/home',
                    'parent_id'   => null,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]
            ]);
            $this->line(' - Đã chèn dữ liệu mẫu cho bảng: bm_pages');
        }

        if (!Schema::hasTable('bm_page_meta')) {
            $sql = <<<SQL
                CREATE TABLE `bm_page_meta` (
                    `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `page_id` bigint(20) UNSIGNED NOT NULL,
                    `meta_key` varchar(255) NOT NULL,
                    `meta_value` text DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `page_id` (`page_id`),
                    KEY `meta_key` (`meta_key`),
                    CONSTRAINT `bm_page_meta_page_id_foreign` FOREIGN KEY (`page_id`) REFERENCES `bm_pages` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_page_meta');
        }
    }

    protected function createPostsTable()
    {
        if (!Schema::hasTable('bm_posts')) {
            $sql = <<<SQL
                CREATE TABLE `bm_posts` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` bigint(20) UNSIGNED DEFAULT NULL,
                    `title` varchar(255) DEFAULT NULL,
                    `slug` varchar(255) DEFAULT NULL,
                    `content` longtext DEFAULT NULL,
                    `excerpt` text DEFAULT NULL,
                    `thumbnail` varchar(255) DEFAULT NULL,
                    `status` enum('draft','pending','publish','trash') DEFAULT 'draft',
                    `post_password` varchar(255) DEFAULT NULL,
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `slug` (`slug`),
                    KEY `fk_posts_user` (`user_id`),
                    CONSTRAINT `fk_posts_user` FOREIGN KEY (`user_id`) REFERENCES `bm_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_posts');
        }

        // Chèn bài viết mặc định
        if (DB::table('bm_posts')->count() === 0) {
            DB::table('bm_posts')->insert([
                [
                    'id'          => 1,
                    'user_id'     => 1,
                    'title'       => 'Chào tất cả mọi người!',
                    'slug'        => 'chao-moi-nguoi',
                    'content'     => '<p>Cảm ơn v&igrave; đ&atilde; sử dụng BM CMS. Đ&acirc;y l&agrave; b&agrave;i viết đầu ti&ecirc;n của bạn. Sửa hoặc x&oacute;a n&oacute;, v&agrave; bắt đầu b&agrave;i viết của bạn nh&eacute;!</p>',
                    'excerpt'     => null,
                    'thumbnail'   => null,
                    'status'      => 'publish',
                    'post_password' => null,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]
            ]);
        }

        if (!Schema::hasTable('bm_post_meta')) {
            $sql = <<<SQL
                CREATE TABLE `bm_post_meta` (
                    `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `post_id` bigint(20) UNSIGNED NOT NULL,
                    `meta_key` varchar(255) NOT NULL,
                    `meta_value` longtext DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `post_id` (`post_id`),
                    KEY `meta_key` (`meta_key`),
                    CONSTRAINT `bm_post_meta_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `bm_posts` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_post_meta');
        }

        if (!Schema::hasTable('bm_post_categories')) {
            $sql = <<<SQL
                CREATE TABLE `bm_post_categories` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `title` varchar(255) DEFAULT NULL,
                    `slug` varchar(255) DEFAULT NULL,
                    `description` text DEFAULT NULL,
                    `thumbnail` varchar(255) DEFAULT NULL,
                    `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `slug` (`slug`),
                    KEY `parent_id` (`parent_id`),
                    CONSTRAINT `bm_post_categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `bm_post_categories` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);

            if (DB::table('bm_post_categories')->count() === 0) {
                // Chèn danh mục mặc định "Chưa phân loại"
                DB::table('bm_post_categories')->insert([
                    [
                        'id'          => 1,
                        'title'       => 'Chưa phân loại',
                        'slug'        => 'chua-phan-loai',
                        'description' => 'Danh mục mặc định',
                        'thumbnail'   => null,
                        'parent_id'   => null,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]
                ]);
            }

            $this->line(' - Đã tạo bảng: bm_post_categories');
        }

        if (!Schema::hasTable('bm_post_category')) {
            $sql = <<<SQL
                CREATE TABLE `bm_post_category` (
                    `post_id` bigint(20) UNSIGNED NOT NULL,
                    `category_id` bigint(20) UNSIGNED NOT NULL,
                    `is_primary` tinyint(1) DEFAULT 0,
                    PRIMARY KEY (`post_id`,`category_id`),
                    KEY `category_id` (`category_id`),
                    CONSTRAINT `bm_post_category_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `bm_posts` (`id`) ON DELETE CASCADE,
                    CONSTRAINT `bm_post_category_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `bm_post_categories` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_post_category');
        }

        if (!Schema::hasTable('bm_post_tags')) {
            $sql = <<<SQL
                CREATE TABLE `bm_post_tags` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `title` varchar(255) DEFAULT NULL,
                    `slug` varchar(255) DEFAULT NULL,
                    `description` text DEFAULT NULL,
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `slug` (`slug`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_post_tags');
        }

        if (!Schema::hasTable('bm_post_tag')) {
            $sql = <<<SQL
                CREATE TABLE `bm_post_tag` (
                    `post_id` bigint(20) UNSIGNED NOT NULL,
                    `tag_id` bigint(20) UNSIGNED NOT NULL,
                    PRIMARY KEY (`post_id`,`tag_id`),
                    KEY `bm_post_tag_ibfk_2` (`tag_id`),
                    CONSTRAINT `bm_post_tag_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `bm_posts` (`id`) ON DELETE CASCADE,
                    CONSTRAINT `bm_post_tag_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `bm_post_tags` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_post_tag');
        }
    }

    protected function createCommentsTable()
    {
        if (!Schema::hasTable('bm_comments')) {
            $sql = <<<SQL
                CREATE TABLE `bm_comments` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `post_id` bigint(20) UNSIGNED NOT NULL,
                    `post_type` enum('post','product') NOT NULL,
                    `user_id` bigint(20) UNSIGNED DEFAULT NULL,
                    `author` varchar(255) NOT NULL,
                    `author_gender` enum('male','female') DEFAULT NULL,
                    `author_phone` varchar(20) DEFAULT NULL,
                    `author_email` varchar(255) DEFAULT NULL,
                    `author_IP` varchar(45) DEFAULT NULL,
                    `content` text NOT NULL,
                    `hvote` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
                    `status` enum('pending','approved','spam') DEFAULT 'pending',
                    `agent` varchar(255) DEFAULT NULL,
                    `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
                    `created_at` timestamp NULL DEFAULT current_timestamp(),
                    `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    KEY `idx_post_id` (`post_id`),
                    KEY `idx_parent_id` (`parent_id`),
                    KEY `idx_user_id` (`user_id`),
                    CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `bm_users` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_comments');
        }
    }

    protected function createEmailTemplatesTable()
    {
        if (!Schema::hasTable('bm_email_templates')) {
            $sql = <<<SQL
                CREATE TABLE `bm_email_templates` (
                    `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `title` varchar(255) NOT NULL,
                    `name` varchar(100) NOT NULL,
                    `subject` varchar(255) NOT NULL,
                    `body` longtext NOT NULL,
                    `layout` varchar(50) NOT NULL DEFAULT 'default',
                    `created_at` datetime DEFAULT current_timestamp(),
                    `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `name` (`name`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);

            if (DB::table('bm_email_templates')->count() === 0) {
                DB::table('bm_email_templates')->insert([
                    [
                        'id' => 1,
                        'title' => 'Gửi mã OTP',
                        'name' => 'email-otp',
                        'subject' => '[[web_name]] Mã xác thực đăng nhập của bạn là [otp_code]',
                        'body' => '<p>Chào&nbsp;<strong>[user_name],</strong></p>' . "\r\n\r\n" . '<p>Bạn vừa yêu cầu đăng nhập vào hệ thống.</p>' . "\r\n\r\n" . '<p><strong>Mã xác thực của bạn là: [otp_code]</strong></p>' . "\r\n\r\n" . '<p>Mã xác thực sẽ hết hạn sau 2 phút. Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.</p>' . "\r\n\r\n" . '<p>Nếu có bất kỳ thắc mắc nào, bạn vui lòng liên hệ với chúng tôi qua&nbsp;<a href="mailto:[email_admin]" title="[email_admin]">[email_admin]</a></p>' . "\r\n\r\n" . '<p>Trân trọng,</p>' . "\r\n\r\n" . '<p><strong>[link_web]</strong></p>',
                        'layout' => 'default',
                        'created_at' => '2025-06-25 15:35:25',
                        'updated_at' => '2026-07-02 16:25:59'
                    ],
                    [
                        'id' => 2,
                        'title' => 'Gửi lại mã OTP',
                        'name' => 'email-otp-resend',
                        'subject' => '[[web_name]] Mã xác thực mới: [otp_code]',
                        'body' => '<p>Xin chào [user_name],</p>' . "\r\n\r\n" . '<p>Bạn vừa yêu cầu mã OTP mới để xác thực đăng nhập.</p>' . "\r\n\r\n" . '<p>Mã OTP của bạn là: <strong>[otp_code]</strong></p>' . "\r\n\r\n" . '<p>Mã xác thực sẽ hết hạn sau 2 phút. Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.</p>' . "\r\n\r\n" . '<p>Nếu có bất kỳ thắc mắc nào, bạn vui lòng liên hệ với chúng tôi qua&nbsp;<a href="mailto:[email_admin]" title="[email_admin]">[email_admin]</a></p>' . "\r\n\r\n" . '<p>Trân trọng,</p>' . "\r\n\r\n" . '<p><strong>[link_web]</strong></p>',
                        'layout' => 'default',
                        'created_at' => '2025-06-27 14:08:27',
                        'updated_at' => '2026-07-02 16:26:18'
                    ],
                    [
                        'id' => 3,
                        'title' => 'Email Form Liên hệ gửi đến KH',
                        'name' => 'contact-to-guest',
                        'subject' => '[web_name] Thông tin liên hệ',
                        'body' => "<p>Kính gửi [full_name],</p>\r\n\r\n<p>Cảm ơn quý khách đã tin tưởng và liên hệ đến Pet Store</p>\r\n\r\n<p>Chúng tôi đã nhận được thông tin của bạn vào lúc [submitted_at].</p>\r\n\r\n<p>Đội ngũ chuyên gia của chúng tôi sẽ liên hệ với quý khách trong thời gian sớm nhất để trao đổi chi tiết hơn về yêu cầu và tư vấn tốt nhất.</p>\r\n\r\n<p>Nếu quý khách có bất kỳ thắc mắc nào, xin vui lòng liên hệ với chúng tôi qua số điện thoại 09999999 hoặc email: [admin_email].</p>\r\n\r\n<p>Xin chân thành cảm ơn&nbsp;quý khách.</p>\r\n\r\n<p>Trân trọng,</p>\r\n\r\n<p>[web_name]</p>\r\n",
                        'layout' => 'default',
                        'created_at' => '2025-08-11 15:53:51',
                        'updated_at' => '2025-08-12 09:46:45'
                    ],
                    [
                        'id' => 4,
                        'title' => 'Email Form Liên hệ gửi đến BQT',
                        'name' => 'contact-to-admin',
                        'subject' => 'Có một form mới từ [web_name]',
                        'body' => "<p>Bạn nhận được một form mới từ website:<br />\nForm: [form_title]<br />\nThời gian: [submitted_at]</p>\n\n<p>Nội dung:<br />\n[form_data]</p>\n",
                        'layout' => 'default',
                        'created_at' => '2025-08-11 16:39:35',
                        'updated_at' => '2025-10-10 10:34:59'
                    ],
                    [
                        'id' => 5,
                        'title' => 'Xác nhận đăng ký tài khoản',
                        'name' => 'register_confirm',
                        'subject' => '[web_name] - Xác nhận đăng ký tài khoản',
                        'body' => "Xin chào [fullname],<br />\r\n<br />\r\nCảm ơn bạn đã đăng ký tài khoản tại <strong>[web_name]</strong>.<br />\r\nVui lòng nhấn vào liên kết dưới đây để xác minh email và kích hoạt tài khoản:<br />\r\n<br />\r\n<a href=\"[confirm_url]\">Xác nhận đăng ký tài khoản</a><br />\r\n<br />\r\nLiên kết này chỉ có hiệu lực trong thời gian ngắn.<br />\r\n<br />\r\nTrân trọng,<br />\r\nĐội ngũ hỗ trợ [web_name]",
                        'layout' => 'default',
                        'created_at' => '2025-10-10 03:30:17',
                        'updated_at' => '2025-10-10 03:45:03'
                    ],
                    [
                        'id' => 6,
                        'title' => 'Đăng ký tài khoản thành công',
                        'name' => 'register_success',
                        'subject' => 'Tài khoản của bạn tại [web_name] đã được kích hoạt',
                        'body' => "Xin chào [fullname],<br />\r\n<br />\r\nTài khoản của bạn đã được kích hoạt thành công!<br />\r\n<br />\r\nThông tin đăng nhập:<br />\r\n<strong>Tên đăng nhập:</strong> [username]<br />\r\n<strong>Mật khẩu:</strong> [password]<br />\r\n<br />\r\nBạn có thể đăng nhập tại: <a href=\"[login_url]\">Đăng nhập</a><br />\r\n<br />\r\nTrân trọng,<br />\r\nĐội ngũ [web_name]",
                        'layout' => 'default',
                        'created_at' => '2025-10-10 03:30:51',
                        'updated_at' => '2025-10-10 03:35:38'
                    ],
                    [
                        'id' => 7,
                        'title' => 'Quên mật khẩu',
                        'name' => 'forgot_password',
                        'subject' => '[web_name] - Yêu cầu đặt lại mật khẩu',
                        'body' => "<p>Xin chào <strong>[fullname]</strong>,</p>\r\n\r\n<p>Bạn đã yêu cầu đặt lại mật khẩu tại [web_name]</p>\r\n\r\n<p>Vui lòng nhấn vào liên kết dưới đây để đặt lại mật khẩu:</p>\r\n\r\n<p><a href=\"[reset_url]\">Đặt lại mật khẩu</a></p>\r\n\r\n<p>Liên kết này sẽ hết hạn sau 1 giờ.</p>\r\n\r\n<p>Trân trọng,<br />\r\nĐội ngũ [web_name]</p>\r\n",
                        'layout' => 'default',
                        'created_at' => '2025-10-10 04:00:05',
                        'updated_at' => '2025-10-10 04:12:32'
                    ]
                ]);
            }

            $this->line(' - Đã tạo bảng: bm_email_templates');
        }
    }

    protected function createCronJobsTable()
    {
        if (!Schema::hasTable('bm_crons')) {
            $sql = <<<SQL
                CREATE TABLE `bm_crons` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `title` varchar(255) NOT NULL,
                  `hook` varchar(191) NOT NULL,
                  `plugin` varchar(100) DEFAULT NULL,
                  `schedule` varchar(50) NOT NULL DEFAULT 'daily',
                  `interval_sec` int(11) NOT NULL DEFAULT 86400,
                  `last_run` datetime DEFAULT NULL,
                  `next_run` datetime DEFAULT NULL,
                  `status` enum('active','paused') NOT NULL DEFAULT 'active',
                  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `bm_crons_hook_unique` (`hook`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_crons');
        }
    }

    protected function createLogsTable()
    {
        if (!Schema::hasTable('bm_admin_logs')) {
            $sql = <<<SQL
                CREATE TABLE `bm_admin_logs` (
                    `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `username` varchar(100) DEFAULT NULL,
                    `page` varchar(100) NOT NULL,
                    `action` varchar(50) NOT NULL,
                    `name_id` varchar(50) DEFAULT NULL,
                    `created_at` datetime DEFAULT current_timestamp(),
                    `ip_address` varchar(45) DEFAULT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_admin_logs');
        }
    }

    protected function createDashboardTables()
    {
        if (!Schema::hasTable('bm_statistics_visit')) {
            $sql = <<<SQL
                CREATE TABLE `bm_statistics_visit` (
                    `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `date` date NOT NULL,
                    `guest` int(11) DEFAULT 0,
                    `visit` int(11) DEFAULT 0,
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `date` (`date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_statistics_visit');
        }

        if (!Schema::hasTable('bm_statistics_visitor')) {
            $sql = <<<SQL
                CREATE TABLE `bm_statistics_visitor` (
                    `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `ip_address` varchar(45) NOT NULL,
                    `browser` varchar(100) DEFAULT NULL,
                    `os` varchar(100) DEFAULT NULL,
                    `version` varchar(50) DEFAULT NULL,
                    `total_visit` int(11) DEFAULT 1,
                    `last_visit_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    `created_at` datetime DEFAULT NULL,
                    `updated_at` datetime DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `unique_visitor` (`ip_address`, `browser`, `os`, `version`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
            SQL;
            DB::statement($sql);$this->line(' - Đã tạo bảng: bm_statistics_visitor');
        }
    }
}