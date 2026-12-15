<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

if (!function_exists('plugin_path')) {
    function plugin_path(string $append = ''): string
    {
        $base = base_path('bm-content/plugins');

        return $append
            ? $base . DIRECTORY_SEPARATOR . ltrim($append, DIRECTORY_SEPARATOR)
            : $base;
    }
}

if (!function_exists('plugin_url')) {
    function plugin_url(string $append = ''): string
    {
        $base = url('bm-content/plugins');

        return $append
            ? $base . '/' . ltrim($append, '/')
            : $base;
    }
}

if (!function_exists('get_active_plugins')) {
    function get_active_plugins(): array
    {
        $plugins = (array) get_option('active_plugins', []);

        // --- BƯỚC ĐỒNG BỘ/LỌC BỎ PLUGIN RÁC (ĐÃ ĐỔI TÊN HOẶC BỊ XÓA CỨNG) ---
        $hasChanges = false;
        foreach ($plugins as $slug => $status) {
            // Kiểm tra xem thư mục plugin có thực sự tồn tại hay không
            // Sử dụng Illuminate\Support\Facades\File hoặc clearstatcache() + is_dir()
            $pluginDir = base_path('bm-content/plugins/' . $slug);
            
            if (!is_dir($pluginDir)) {
                unset($plugins[$slug]);
                $hasChanges = true; // Đánh dấu có sự thay đổi
            }
        }

        // Nếu có plugin rác bị loại bỏ, cập nhật lại luôn vào DB để làm sạch dữ liệu
        if ($hasChanges) {
            update_option('active_plugins', $plugins, 'yes');
        }

        return $plugins;
    }
}

if (!function_exists('set_plugin_status')) {
    function set_plugin_status(string $slug, bool $status)
    {
        $plugins = get_active_plugins();
        $oldStatus = $plugins[$slug] ?? false;

        $plugins[$slug] = $status;
        update_option('active_plugins', $plugins, 'yes');

        // Bổ sung Trigger Hook khi trạng thái thay đổi
        if ($oldStatus !== $status) {
            if ($status === true) {
                // Hook kích hoạt plugin
                do_action("activate_plugin_{$slug}");
                do_action('activate_plugin', $slug);
            } else {
                // Hook ngừng kích hoạt plugin
                do_action("deactivate_plugin_{$slug}");
                do_action('deactivate_plugin', $slug);
            }
        }
    }
}

if (!function_exists('is_plugin_active')) {
    function is_plugin_active(string $slug): bool
    {
        $plugins = get_active_plugins();
        return $plugins[$slug] ?? false;
    }
}

if (!function_exists('get_plugin_info')) {
    function get_plugin_info(string $slug): array
    {
        $path = plugin_path("{$slug}/plugin.json");

        if (!File::exists($path)) {
            return [];
        }

        return json_decode(File::get($path), true) ?? [];
    }
}