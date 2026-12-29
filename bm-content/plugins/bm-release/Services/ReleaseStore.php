<?php
namespace BmContent\Plugins\BmRelease\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\File;
use RuntimeException;

/** Danh sách bản phát hành, lưu trong storage/app/bm-releases/releases.json cạnh các gói ZIP */
class ReleaseStore
{
    public static function path(string $file = ''): string
    {
        return storage_path('app/bm-releases' . ($file !== '' ? "/{$file}" : ''));
    }

    /** Mới nhất trước, trong cùng một plugin thì xếp theo số phiên bản */
    public static function all(): array
    {
        return static::read()['releases'];
    }

    public static function find(string $id): ?array
    {
        return static::all()[$id] ?? null;
    }

    /** Phiên bản, hướng dẫn và nhật ký đã công bố trên máy chủ PHP cũ, trước khi có plugin này */
    public static function legacy(string $type, string $slug): array
    {
        static $data;
        $data ??= json_decode(File::get(dirname(__DIR__) . '/data/legacy.json'), true);

        return ($type === 'core' ? $data['core'] : $data['plugins'][$slug] ?? null) ?? [];
    }

    public static function exportedHash(): ?string
    {
        return static::read()['exported'] ?? null;
    }

    public static function of(string $type, string $slug, ?string $status = null): array
    {
        $list = array_filter(static::all(), fn ($r) => $r['type'] === $type && $r['slug'] === $slug && (!$status || $r['status'] === $status));
        uasort($list, fn ($a, $b) => version_compare($b['version'], $a['version']));

        return array_values($list);
    }

    /** Sửa dữ liệu trong khóa, để hai người thao tác cùng lúc không ghi đè nhau */
    public static function change(callable $callback): void
    {
        File::ensureDirectoryExists(static::path());
        $lock = fopen(static::path('releases.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX)) {
            throw new RuntimeException('Không khóa được danh sách phát hành. Hãy kiểm tra quyền ghi của thư mục storage.');
        }

        try {
            $data = $callback(static::read());
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            File::replace(static::path('releases.json'), $json);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    protected static function read(): array
    {
        $file = static::path('releases.json');
        if (!is_file($file)) return ['releases' => []];

        $data = json_decode(File::get($file), true);
        if (!is_array($data) || !is_array($data['releases'] ?? null)) {
            throw new RuntimeException('File releases.json trong storage/app/bm-releases bị hỏng.');
        }

        return $data;
    }
}
