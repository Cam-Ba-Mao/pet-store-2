<?php
namespace BmContent\Plugins\BmRelease\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use ZipArchive;

/** Danh sách bản đang phát hành cho website khác, và bộ file để chạy máy chủ cập nhật trên hosting không có bm-admin */
class ServerBundle
{
    /** Phải nằm trong danh sách máy chủ mà bm-admin cho phép (filter bm_update_hosts) */
    public static function url(): string
    {
        return rtrim((string) apply_filters('bm_release_base_url', 'https://bamaodev.com/bm-cms'), '/');
    }

    /** Website này có đang chạy đúng tên miền mà các website khác hỏi bản cập nhật không */
    public static function isThisSite(): bool
    {
        $name = fn ($host) => preg_replace('/^www\\./', '', strtolower((string) $host));

        return $name(request()->getHost()) === $name(parse_url(static::url(), PHP_URL_HOST));
    }

    public static function latest(): array
    {
        $latest = [];
        foreach (ReleaseStore::all() as $release) {
            $key = $release['type'] . ':' . $release['slug'];
            if ($release['status'] === 'published' && (!isset($latest[$key]) || version_compare($release['version'], $latest[$key]['version'], '>'))) {
                $latest[$key] = $release;
            }
        }
        ksort($latest);

        return $latest;
    }

    /** Nội dung releases.json trên máy chủ. Chỉ có bản đã phát hành, không có bản nháp */
    public static function catalog(): array
    {
        $catalog = ['core' => null, 'plugins' => []];
        foreach (static::latest() as $r) {
            $item = [
                'version' => $r['version'],
                'release_date' => $r['release_date'],
                'package_url' => static::url() . '/packages/' . $r['package'],
                'sha256' => $r['sha256'],
                'requires_php' => $r['requires_php'],
            ];

            if ($r['type'] === 'core') {
                $catalog['core'] = $item + ['changelog' => $r['changelog']];
                continue;
            }

            $info = $r['info'];
            $catalog['plugins'][$r['slug']] = $item + [
                'requires_core' => $r['requires_core'],
                // Các trường của cửa sổ "Xem chi tiết". Phía nhận in thẳng HTML, nên chữ thường phải được mã hóa
                'name' => $r['name'],
                'slug' => $r['slug'],
                'author' => $info['author'] ?? '',
                'author_uri' => $info['author_uri'] ?? '',
                'description' => '<p>' . nl2br(e($info['description'] ?? '')) . '</p>',
                'setting' => $info['setting'] ?? '',
                'banner' => !empty($r['image']) ? static::url() . '/images/' . $r['image'] : ($info['banner'] ?? ''),
                'php_required' => $r['requires_php'] ? $r['requires_php'] . ' hoặc hơn' : '',
                'change_log' => static::changelogHtml($r['slug']),
            ];
        }

        return $catalog;
    }

    /** Plugin từng có trên máy chủ cũ mà chưa phát hành ở đây: "Xem chi tiết" vẫn hiện như trước */
    public static function legacyInfo(string $slug): ?array
    {
        $info = ReleaseStore::legacy('plugin', $slug);
        if (!$info) return null;

        return $info + ['slug' => $slug, 'banner' => static::legacyBanner($slug) ? static::url() . "/images/{$slug}.png" : ''];
    }

    public static function legacyBanner(string $slug): ?string
    {
        if (!ReleaseStore::legacy('plugin', $slug)) return null;
        $file = plugin_path($slug) . '/assets/images/banner-772x250.png';

        return is_file($file) ? $file : null;
    }

    protected static function changelogHtml(string $slug): string
    {
        $releases = ReleaseStore::of('plugin', $slug, 'published');
        $legacy = ReleaseStore::legacy('plugin', $slug);
        $html = '';
        foreach ($releases as $r) {
            $html .= '<h4>' . e($r['version']) . '</h4><p>Ngày phát hành: ' . e($r['release_date']) . '</p><ul>'
                . implode('', array_map(fn ($line) => '<li>' . e($line) . '</li>', $r['changelog'])) . '</ul>';
        }

        // Nối nhật ký cũ, trừ khi bản đó đã được phát hành lại ở đây
        return in_array($legacy['version'] ?? null, array_column($releases, 'version'), true) ? $html : $html . ($legacy['change_log'] ?? '');
    }

    public static function hash(): string
    {
        return hash('sha256', json_encode(static::catalog()));
    }

    /** Đường dẫn file ZIP tạm, nơi gọi tự xóa */
    public static function export(): string
    {
        $latest = static::latest();
        if (!$latest) {
            throw new RuntimeException('Chưa có bản nào được phát hành.');
        }

        $path = ReleaseStore::path('export-' . bin2hex(random_bytes(6)) . '.zip');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Không tạo được file ZIP. Hãy kiểm tra quyền ghi của thư mục storage.');
        }

        $server = dirname(__DIR__) . '/server';
        foreach (['common.php', 'core/check-core-update.php', 'plugins/check-update.php', 'plugins/info.php'] as $file) {
            $zip->addFile("{$server}/{$file}", "bm-cms/{$file}");
        }
        foreach ($latest as $release) {
            $package = ReleaseStore::path('packages/' . $release['package']);
            if (!is_file($package) || !hash_equals($release['sha256'], hash_file('sha256', $package))) {
                $zip->unchangeAll();
                @$zip->close();
                File::delete($path);
                throw new RuntimeException("Gói {$release['name']} {$release['version']} bị mất hoặc đã bị sửa. Hãy ngừng phát hành bản đó rồi tạo bản mới.");
            }
            $zip->addFile($package, "bm-cms/packages/{$release['package']}");
            if (!empty($release['image']) && is_file(ReleaseStore::path('images/' . $release['image']))) {
                $zip->addFile(ReleaseStore::path('images/' . $release['image']), 'bm-cms/images/' . $release['image']);
            }
            $zip->setCompressionName("bm-cms/packages/{$release['package']}", ZipArchive::CM_STORE);
        }
        $zip->addFromString('bm-cms/index.html', '');
        $zip->addFromString('bm-cms/packages/index.html', '');
        // .htaccess của bm-admin chặn mọi file .php. Bật rewrite riêng ở đây thì luật đó không áp dụng cho bm-cms
        $zip->addFromString('bm-cms/.htaccess', "<IfModule mod_rewrite.c>\n    RewriteEngine On\n</IfModule>\n");
        // Để cuối cùng: khi tải lên theo thứ tự thì gói đã có mặt trước khi website thấy bản mới
        $zip->addFromString('bm-cms/releases.json', json_encode(static::catalog(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        if (!@$zip->close()) {
            File::delete($path);
            throw new RuntimeException('Không ghi được file ZIP.');
        }

        $hash = static::hash();
        ReleaseStore::change(fn ($data) => ['exported' => $hash] + $data);

        return $path;
    }

    /** Hỏi máy chủ như một website cũ rồi so với danh sách ở đây. Trả về các điểm chưa khớp */
    public static function check(): array
    {
        $catalog = static::catalog();
        $problems = [];

        $core = static::ask('core/check-core-update.php', ['version' => '0.0.0']);
        $plugins = $catalog['plugins']
            ? static::ask('plugins/check-update.php', ['plugins' => array_map(fn () => '0.0.0', $catalog['plugins'])])['updates'] ?? []
            : [];

        $expected = $catalog['plugins'];
        if ($catalog['core']) {
            $expected = ['bm-admin (core)' => $catalog['core']] + $expected;
            $plugins['bm-admin (core)'] = ['new_version' => $core['version'] ?? null] + $core;
        } elseif (!empty($core['has_update'])) {
            $problems[] = 'Máy chủ vẫn báo có bản core ' . ($core['version'] ?? '');
        }

        foreach ($expected as $slug => $item) {
            $found = $plugins[$slug] ?? [];
            if (($found['new_version'] ?? null) !== $item['version'] || ($found['sha256'] ?? null) !== $item['sha256']) {
                $problems[] = "{$slug}: máy chủ đang có " . ($found['new_version'] ?? 'chưa có bản nào') . ", ở đây là {$item['version']}";
            } elseif (!Http::timeout(10)->withOptions(['allow_redirects' => false])->head($item['package_url'])->successful()) {
                $problems[] = "{$slug}: chưa có file " . basename($item['package_url']) . ' trên máy chủ';
            }
        }

        return $problems;
    }

    protected static function ask(string $file, array $body): array
    {
        $response = Http::timeout(10)->post(static::url() . '/' . $file, $body);
        if (!$response->successful() || !is_array($response->json())) {
            throw new RuntimeException("Máy chủ không trả lời đúng ở {$file} (mã {$response->status()}).");
        }

        return $response->json();
    }
}
