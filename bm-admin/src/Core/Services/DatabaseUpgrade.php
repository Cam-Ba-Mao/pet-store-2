<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nâng cấp cấu trúc database của website đang chạy, giống bước "Update database" của WordPress.
 * Chỉ thêm, không xóa dữ liệu, và chạy lại nhiều lần vẫn an toàn.
 */
class DatabaseUpgrade
{
    const VERSION = 3;

    public static function current(): int
    {
        return (int) get_option('bm_db_version', 1);
    }

    /** Có bước nâng cấp chưa chạy */
    public static function needed(): bool
    {
        return static::current() < self::VERSION;
    }

    /** Chờ duyệt, lịch sử bản sửa, tự động lưu. Chưa nâng cấp thì hệ thống chạy như cũ */
    public static function ready(): bool
    {
        return static::current() >= 2;
    }

    /** Hẹn giờ đăng */
    public static function canSchedule(): bool
    {
        return static::current() >= 3;
    }

    public static function run(): void
    {
        foreach (['bm_posts', 'bm_pages'] as $table) {
            static::addStatus($table, 'pending');
            static::addStatus($table, 'future');
        }
        static::addPostIndex();
        static::createRevisions();

        // Chỉ cấp quyền ở lần nâng cấp đầu, để không bật lại quyền mà quản trị viên đã bỏ
        if (!static::ready()) {
            static::grantPostAbilities();
        }

        update_option('bm_db_version', self::VERSION);
    }

    /** Thêm một trạng thái, giữ nguyên các trạng thái đang có */
    protected static function addStatus(string $table, string $status): void
    {
        $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` LIKE 'status'");
        if (!$column || !preg_match('/^enum\((.*)\)$/i', $column->Type, $match) || str_contains($match[1], "'{$status}'")) {
            return;
        }

        DB::statement("ALTER TABLE `{$table}` MODIFY `status` ENUM({$match[1]},'{$status}') DEFAULT 'draft'");
    }

    /** Danh sách bài luôn lọc theo trạng thái và xếp theo ngày */
    protected static function addPostIndex(): void
    {
        if (!Schema::hasIndex('bm_posts', 'bm_posts_status_created')) {
            DB::statement('ALTER TABLE `bm_posts` ADD INDEX `bm_posts_status_created` (`status`, `created_at`)');
        }
    }

    protected static function createRevisions(): void
    {
        DB::statement("
            CREATE TABLE IF NOT EXISTS `bm_revisions` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `object_type` varchar(20) NOT NULL,
                `object_id` bigint(20) UNSIGNED NOT NULL,
                `user_id` bigint(20) UNSIGNED DEFAULT NULL,
                `kind` enum('revision','autosave') NOT NULL DEFAULT 'revision',
                `title` varchar(255) DEFAULT NULL,
                `content` longtext DEFAULT NULL,
                `excerpt` text DEFAULT NULL,
                `created_at` timestamp NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `bm_revisions_object` (`object_type`, `object_id`, `kind`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    /**
     * Thêm hai quyền mới: publish (xuất bản) và edit_others (sửa bài của người khác).
     * Vai trò đang sửa được bài thì giữ như cũ, trừ author và contributor theo đúng WordPress.
     */
    protected static function grantPostAbilities(): void
    {
        $rows = DB::table('bm_permissions')->whereIn('module', PostPolicy::MODULES)
            ->where(['action' => 'edit', 'allowed' => 1])->get(['role_key', 'module']);

        foreach ($rows as $row) {
            $actions = match ($row->role_key) {
                'author' => ['publish'],
                'contributor' => [],
                default => ['publish', 'edit_others'],
            };

            foreach ($actions as $action) {
                DB::table('bm_permissions')->insertOrIgnore([
                    'role_key' => $row->role_key, 'module' => $row->module, 'action' => $action, 'allowed' => 1,
                ]);
            }
        }
    }

    /** Quyền mặc định của author và contributor, chỉ dùng khi cài mới */
    public static function seedAuthorRoles(): void
    {
        foreach (['author', 'contributor'] as $role) {
            foreach (['index', 'create', 'edit', 'delete'] as $action) {
                DB::table('bm_permissions')->insertOrIgnore([
                    'role_key' => $role, 'module' => 'post', 'action' => $action, 'allowed' => 1,
                ]);
            }
        }
    }
}
