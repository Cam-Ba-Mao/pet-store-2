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
    /**
     * Bật hoặc tắt plugin. Khi bật, plugin được chạy thử trước
     *
     * @throws \RuntimeException khi plugin lỗi, lúc đó plugin vẫn tắt
     */
    function set_plugin_status(string $slug, bool $status)
    {
        $status
            ? \BmAdmin\Core\Services\PluginManager::activate($slug)
            : \BmAdmin\Core\Services\PluginManager::deactivate($slug);
    }
}

if (!function_exists('is_plugin_active')) {
    function is_plugin_active(string $slug): bool
    {
        $plugins = get_active_plugins();
        return $plugins[$slug] ?? false;
    }
}

if (!function_exists('is_plugin_slug')) {
    /** Tên thư mục plugin hợp lệ, không cho dấu chấm hay dấu gạch chéo để không trỏ ra ngoài thư mục plugin */
    function is_plugin_slug($slug): bool
    {
        return is_string($slug) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $slug) === 1;
    }
}

if (!function_exists('bm_plugin_updates')) {
    /**
     * Các bản cập nhật plugin đang có: [slug => ['new_version' => ..., 'package_url' => ...]]
     * Kết quả được nhớ 12 giờ. Khi máy chủ cập nhật lỗi thì thử lại sau 10 phút, để trang plugin không phải chờ mỗi lần mở.
     */
    function bm_plugin_updates(bool $fresh = false): array
    {
        $cached = \Illuminate\Support\Facades\Cache::get('bm_plugin_updates');
        if (!$fresh && is_array($cached)) {
            return $cached;
        }

        $installed = [];
        foreach (glob(plugin_path() . '/*', GLOB_ONLYDIR) as $path) {
            $info = get_plugin_info(basename($path));
            $installed[$info['slug'] ?? strtolower(basename($path))] = $info['version'] ?? '1.0.0';
        }

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(5)
                ->post('https://bamaodev.com/bm-cms/plugins/check-update.php', ['plugins' => $installed]);
            if ($response->successful()) {
                $updates = (array) ($response->json('updates') ?? []);
                \Illuminate\Support\Facades\Cache::put('bm_plugin_updates', $updates, now()->addHours(12));
                return $updates;
            }
        } catch (\Exception $e) {
            // Máy chủ cập nhật không phản hồi
        }

        \Illuminate\Support\Facades\Cache::put('bm_plugin_updates', $cached ?? [], now()->addMinutes(10));

        return $cached ?? [];
    }
}

if (!function_exists('get_plugin_info')) {
    function get_plugin_info(string $slug): array
    {
        if (!is_plugin_slug($slug)) {
            return [];
        }

        $path = plugin_path("{$slug}/plugin.json");

        if (!File::exists($path)) {
            return [];
        }

        return json_decode(File::get($path), true) ?? [];
    }
}