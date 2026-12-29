<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Str;
use RuntimeException;

/** Nạp, kích hoạt và ngừng plugin. Plugin chỉ được ghi là đang bật sau khi đã chạy thử không lỗi */
class PluginManager
{
    /** Nạp mã của plugin vào lượt truy cập này */
    public static function load(string $slug): bool
    {
        $file = plugin_path($slug) . '/PluginServiceProvider.php';
        if (!is_file($file)) return false;

        require_once $file;

        $class = 'BmContent\\Plugins\\' . Str::studly($slug) . '\\PluginServiceProvider';
        if (!class_exists($class)) return false;

        app()->register($class);

        return true;
    }

    /** @throws RuntimeException khi plugin lỗi. Lúc đó plugin vẫn tắt */
    public static function activate(string $slug): void
    {
        if (is_plugin_active($slug)) return;

        $name = get_plugin_info($slug)['name'] ?? $slug;

        PackageInstaller::checkRequirements(plugin_path($slug), 'plugin');
        PackageInstaller::checkSyntax(plugin_path($slug));
        $before = SiteHealth::probe();

        try {
            if (!static::load($slug)) {
                throw new RuntimeException('không tìm thấy PluginServiceProvider đúng namespace');
            }

            // Plugin đã nạp xong nên nghe được lệnh này để tạo bảng, thêm cài đặt ban đầu
            do_action("activate_plugin_{$slug}");
            do_action('activate_plugin', $slug);
        } catch (\Throwable $e) {
            report($e);
            throw new RuntimeException("Plugin {$name} gặp lỗi khi chạy thử nên chưa được bật: " . ($e->getFile() === __FILE__ ? $e->getMessage() . '.' : RecoveryMode::describe($e)), 0, $e);
        }

        static::save($slug, true);
        RecoveryMode::forget($slug);

        if ($page = SiteHealth::broken($before)) {
            static::save($slug, false);
            throw new RuntimeException("Plugin {$name} làm trang {$page} báo lỗi nên đã được tắt lại. Chi tiết lỗi nằm trong file log.");
        }
    }

    public static function deactivate(string $slug): void
    {
        if (!is_plugin_active($slug)) return;

        static::save($slug, false);
        RecoveryMode::forget($slug);

        do_action("deactivate_plugin_{$slug}");
        do_action('deactivate_plugin', $slug);
    }

    protected static function save(string $slug, bool $status): void
    {
        $plugins = get_active_plugins();
        $plugins[$slug] = $status;
        update_option('active_plugins', $plugins, 'yes');
    }
}
