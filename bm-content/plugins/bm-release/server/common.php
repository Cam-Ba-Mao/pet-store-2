<?php
// Phần trả lời các website đang chạy bm-admin. Plugin dùng khi website này là máy chủ cập nhật,
// và bộ file tải về cũng dùng cho hosting không có bm-admin. Chạy được từ PHP 7.0, không cần Laravel.

/** Website gửi {"version": "1.0.0"}, trả về bản core mới hơn nếu có */
function bm_cms_core(array $catalog, array $input): array
{
    $core = $catalog['core'] ?? null;
    $version = isset($input['version']) && is_string($input['version']) ? $input['version'] : '0.0.0';

    if (!$core || !version_compare($core['version'], $version, '>')) {
        return ['has_update' => false];
    }

    return ['has_update' => true] + $core;
}

/** Website gửi {"plugins": {"bm-seo": "1.0.0"}}, trả về các plugin có bản mới hơn */
function bm_cms_updates(array $catalog, array $input): array
{
    $plugins = $catalog['plugins'] ?? [];
    $installed = isset($input['plugins']) && is_array($input['plugins']) ? $input['plugins'] : [];
    $updates = [];

    foreach ($installed as $slug => $version) {
        if (!isset($plugins[$slug]) || !is_string($version)) continue;

        $plugin = $plugins[$slug];
        if (version_compare($plugin['version'], $version, '>')) {
            $updates[$slug] = [
                'name' => $plugin['name'],
                'slug' => $slug,
                'new_version' => $plugin['version'],
                'package_url' => $plugin['package_url'],
                'sha256' => $plugin['sha256'],
                'requires_php' => $plugin['requires_php'],
                'requires_core' => $plugin['requires_core'],
            ];
        }
    }

    return ['updates' => $updates];
}

/** Nội dung cửa sổ "Xem chi tiết" ở trang Plugins, null nếu không có plugin đó */
function bm_cms_info(array $catalog, $slug)
{
    return is_string($slug) ? ($catalog['plugins'][$slug] ?? null) : null;
}

// Phần dưới chỉ dùng cho bộ file chạy riêng

function bm_cms_catalog(): array
{
    $file = __DIR__ . '/releases.json';
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

    return is_array($data) ? $data : [];
}

function bm_cms_input(): array
{
    $data = json_decode((string) file_get_contents('php://input'), true);

    return is_array($data) ? $data : $_POST;
}

function bm_cms_reply($data, int $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
