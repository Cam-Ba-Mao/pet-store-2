<?php
namespace BmContent\Plugins\BmRelease\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/** Đóng gói core hoặc một plugin thành ZIP đúng định dạng mà bm-admin nhận khi cập nhật */
class PackageBuilder
{
    /** Không bao giờ đưa vào gói: file của công cụ, nhật ký, khóa, dữ liệu sao lưu */
    const EXCLUDE = [
        '#(^|/)(node_modules|\.git|\.idea|\.vscode|\.svn)(/|$)#i',
        '#(^|/)(\.env[^/]*|\.DS_Store|Thumbs\.db|\.gitignore|\.gitattributes)$#i',
        // Trừ vendor, vì thư viện có thể cần file .pem của nó
        '#^(?!(.*/)?vendor/).*\.(log|sql|sqlite|bak|key|pem|zip|swp)$#i',
        '#^test-backup\.txt$#',
        '#^filemanager/cache/#',
    ];

    /** Mã nguồn SCSS/JS chưa biên dịch, website không dùng khi chạy */
    const SOURCES = ['#^html/(src/|gulpfile[^/]*\.js$|package[^/]*\.json$)#', '#^filemanager/html/#'];

    const REQUIRED = [
        'core' => ['src/Core/AdminServiceProvider.php', 'version.json'],
        'plugin' => ['plugin.json', 'PluginServiceProvider.php'],
    ];

    /** Core và các plugin có thể phát hành: khóa là 'core' hoặc tên thư mục plugin */
    public static function sources(): array
    {
        $list = ['core' => static::source('core', 'bm-admin')];
        foreach (glob(plugin_path() . '/*', GLOB_ONLYDIR) as $dir) {
            if (is_plugin_slug(basename($dir)) && is_file($dir . '/plugin.json')) {
                $list['plugin:' . basename($dir)] = static::source('plugin', basename($dir));
            }
        }

        return $list;
    }

    public static function source(string $type, string $folder): array
    {
        $dir = $type === 'core' ? base_path('bm-admin') : plugin_path($folder);
        $manifest = $dir . ($type === 'core' ? '/version.json' : '/plugin.json');
        $info = is_file($manifest) ? json_decode(File::get($manifest), true) : null;
        $valid = is_array($info);
        $info = $valid ? $info : [];

        return [
            'type' => $type,
            'folder' => $folder,
            // Phía nhận tra bản cập nhật theo slug trong plugin.json, còn thư mục trong gói theo tên thư mục
            'slug' => $type === 'core' ? 'bm-admin' : (string) ($info['slug'] ?? strtolower($folder)),
            'name' => $type === 'core' ? 'BM Admin (core)' : (string) ($info['name'] ?? $folder),
            'version' => (string) ($info['version'] ?? '1.0.0'),
            'dir' => $dir,
            'manifest' => $manifest,
            'info' => $info,
            'valid' => $valid,
        ];
    }

    /**
     * @param array $input version, changelog (mảng), release_date, requires_php, requires_core, with_sources, setting (HTML)
     */
    public static function build(array $source, array $input): array
    {
        ['type' => $type, 'slug' => $slug, 'dir' => $dir] = $source;
        $version = $input['version'];

        if (!$source['valid'] || !is_plugin_slug($slug)) {
            throw new RuntimeException('File ' . basename($source['manifest']) . ' không đọc được hoặc có slug không hợp lệ.');
        }
        static::checkVersion($source, $version);

        $manifest = ['version' => $version] + $source['info'];
        foreach ($type === 'core' ? ['requires_php'] : ['requires_php', 'requires_core'] as $key) {
            unset($manifest[$key]);
            if ($input[$key]) $manifest[$key] = $input[$key];
        }
        if ($type === 'plugin') {
            unset($manifest['setting']);
            if ($input['setting']) $manifest['setting'] = $input['setting'];
        }
        // Giữ thứ tự trường cũ để file không bị xáo trộn trong git
        $manifest = array_merge(array_intersect_key($source['info'], $manifest), $manifest);
        $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $files = static::files($dir, $input['with_sources']);
        foreach (self::REQUIRED[$type] as $file) {
            if (!isset($files[$file])) throw new RuntimeException("Thiếu file {$file}, nên website khác sẽ từ chối gói này.");
        }
        static::checkSyntax($files);

        File::ensureDirectoryExists(ReleaseStore::path('packages'));
        $id = bin2hex(random_bytes(6));
        $name = "{$slug}-{$version}-{$id}.zip";
        $path = ReleaseStore::path("packages/{$name}");
        $banner = $dir . '/assets/images/banner-772x250.png';
        $image = $type === 'plugin' && is_file($banner) ? "{$slug}-{$id}.png" : null;

        try {
            static::zip($path, $source['folder'], $files, basename($source['manifest']), $json);

            if ($image) {
                File::ensureDirectoryExists(ReleaseStore::path('images'));
                File::copy($banner, ReleaseStore::path("images/{$image}"));
            }

            $newest = static::newest($files);
            File::replace($source['manifest'], $json . "\n");
            clearstatcache();

            $release = [
                'id' => $id,
                'type' => $type,
                'slug' => $slug,
                'name' => $source['name'],
                'version' => $version,
                'status' => 'draft',
                'changelog' => $input['changelog'],
                'release_date' => $input['release_date'],
                'requires_php' => $input['requires_php'],
                'requires_core' => $type === 'core' ? null : $input['requires_core'],
                'package' => $name,
                'sha256' => hash_file('sha256', $path),
                'size' => filesize($path),
                'files' => count($files),
                'source_mtime' => max($newest, filemtime($source['manifest'])),
                'image' => $image,
                'info' => array_intersect_key($manifest, array_flip(['description', 'author', 'author_uri', 'setting', 'banner'])),
            ];

            ReleaseStore::change(function ($data) use ($release) {
                foreach ($data['releases'] as $other) {
                    if ([$other['type'], $other['slug'], $other['version']] === [$release['type'], $release['slug'], $release['version']]) {
                        throw new RuntimeException("Bản {$release['version']} vừa được người khác tạo.");
                    }
                }
                $data['releases'] = [$release['id'] => $release] + $data['releases'];
                return $data;
            });
        } catch (\Throwable $e) {
            File::delete($path);
            if ($image) File::delete(ReleaseStore::path("images/{$image}"));
            throw $e;
        }

        return $release;
    }

    protected static function checkVersion(array $source, string $version): void
    {
        $releases = ReleaseStore::of($source['type'], $source['slug']);
        foreach ($releases as $release) {
            if ($release['version'] === $version) {
                throw new RuntimeException("Bản {$version} đã có trong lịch sử. Hãy chọn số mới, hoặc xóa bản nháp đó trước.");
            }
        }

        $published = ReleaseStore::of($source['type'], $source['slug'], 'published')[0]['version'] ?? null;
        if ($published && version_compare($version, $published, '<')) {
            throw new RuntimeException("Phải lớn hơn bản đang phát hành ({$published}), nếu không website khác sẽ không thấy bản mới.");
        }
        if (version_compare($version, $source['version'], '<')) {
            throw new RuntimeException("Không được nhỏ hơn phiên bản hiện tại của mã nguồn ({$source['version']}).");
        }
    }

    /** [đường dẫn trong gói => đường dẫn thật] */
    public static function files(string $dir, bool $withSources = false): array
    {
        $patterns = array_merge(self::EXCLUDE, $withSources ? [] : self::SOURCES);
        $root = strlen($dir) + 1;
        $relative = fn ($file) => str_replace('\\', '/', substr($file->getPathname(), $root));

        // Bỏ cả thư mục ngay từ đầu, không phải đi hết node_modules
        $iterator = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            function ($file) use ($patterns, $relative) {
                if ($file->isLink()) return false;
                $path = $relative($file) . ($file->isDir() ? '/' : '');
                foreach ($patterns as $pattern) {
                    if (preg_match($pattern, $path)) return false;
                }
                return true;
            }
        ));

        $files = [];
        foreach ($iterator as $file) {
            if ($file->isFile()) $files[$relative($file)] = $file->getPathname();
        }
        ksort($files);

        return $files;
    }

    /** Lần sửa file gần nhất, để biết mã nguồn có thay đổi sau bản phát hành hay không */
    public static function newest(array $files): int
    {
        return $files ? max(array_map(fn ($file) => (int) @filemtime($file), $files)) : 0;
    }

    /** Cùng cách soát với phía nhận, để lỗi lộ ra ở đây chứ không phải trên website của khách */
    protected static function checkSyntax(array $files): void
    {
        foreach ($files as $path => $file) {
            if (!str_ends_with($path, '.php') || str_ends_with($path, '.blade.php') || str_contains("/{$path}", '/vendor/')) continue;

            try {
                token_get_all(File::get($file), TOKEN_PARSE);
            } catch (\ParseError $e) {
                throw new RuntimeException("File {$path} lỗi cú pháp ở dòng {$e->getLine()}, nên chưa đóng gói.");
            }
        }
    }

    protected static function zip(string $path, string $folder, array $files, string $manifest, string $json): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Không tạo được file ZIP. Hãy kiểm tra quyền ghi của thư mục storage.');
        }

        $ok = true;
        foreach ($files as $name => $file) {
            $ok = $ok && ($name === $manifest ? $zip->addFromString("{$folder}/{$name}", $json) : $zip->addFile($file, "{$folder}/{$name}"));
        }
        // close() mới thật sự ghi file, nên lỗi đọc file hoặc hết ổ đĩa hiện ra ở đây
        if (!@$zip->close() || !$ok) {
            throw new RuntimeException('Không ghi được đủ file vào gói ZIP.');
        }

        $check = new ZipArchive();
        if ($check->open($path, ZipArchive::CHECKCONS) !== true || $check->numFiles !== count($files)
            || $check->getFromName("{$folder}/{$manifest}") !== $json) {
            throw new RuntimeException('Gói ZIP vừa tạo bị hỏng, hãy thử lại.');
        }
        $check->close();
    }
}
