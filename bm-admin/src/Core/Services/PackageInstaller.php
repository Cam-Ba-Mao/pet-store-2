<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Tải và cài gói cập nhật cho core và plugin, và cài plugin hoặc giao diện từ file ZIP tải lên.
 * Gói được giải nén ra thư mục tạm, kiểm tra xong mới đổi chỗ với bản cũ. Bản cũ được giữ trong storage/app/backups.
 */
class PackageInstaller
{
    const KEEP_BACKUPS = 3;

    // Giới hạn khi giải nén, để file ZIP nhỏ không bung ra làm đầy ổ đĩa
    const MAX_FILES = 30000;
    const MAX_BYTES = 500 * 1024 * 1024;

    /** File phải có trong từng loại gói */
    const REQUIRED = [
        'plugin' => ['plugin.json', 'PluginServiceProvider.php'],
        'theme'  => ['style.css', 'functions.php'],
    ];

    /** Máy chủ được phép tải gói. Plugin có thể thêm qua filter bm_update_hosts */
    public static function allowedHosts(): array
    {
        return (array) apply_filters('bm_update_hosts', ['bamaodev.com', 'www.bamaodev.com']);
    }

    /**
     * Thay thư mục $target bằng thư mục $folder nằm trong gói ZIP
     *
     * @param string      $url      Địa chỉ gói, phải lấy từ máy chủ cập nhật chứ không lấy từ trình duyệt
     * @param string      $folder   Tên thư mục cần có trong gói, ví dụ bm-admin hoặc slug của plugin
     * @param string      $target   Thư mục sẽ được thay
     * @param array       $required Các file phải có trong thư mục đó thì gói mới hợp lệ
     * @param string|null $sha256   Mã kiểm tra do máy chủ cập nhật công bố, bắt buộc phải có
     */
    public static function replace(string $url, string $folder, string $target, array $required, ?string $sha256 = null): void
    {
        // Không có mã kiểm tra thì không biết gói có bị thay giữa đường hay không
        if (!is_string($sha256) || !preg_match('/^[0-9a-f]{64}$/i', $sha256)) {
            throw new RuntimeException('Máy chủ cập nhật chưa công bố mã kiểm tra SHA-256 của gói này, nên chưa cài.');
        }

        $work = storage_path('app/updates/' . bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($work);

        try {
            $zip = $work . '/package.zip';
            static::download($url, $zip, $sha256);
            static::extract($zip, $work . '/files');

            $source = static::findFolder($work . '/files', $folder);
            foreach ($required as $file) {
                if (!is_file($source . '/' . $file)) {
                    throw new RuntimeException("Gói cập nhật thiếu file {$file}.");
                }
            }

            $kind = $folder === 'bm-admin' ? 'core' : 'plugin';
            if (static::packageInfo($source, $kind, '')['version'] === '') {
                throw new RuntimeException('Gói cập nhật không ghi số phiên bản.');
            }
            static::checkRequirements($source, $kind);
            static::checkSyntax($source);

            static::swap($source, $target, $folder);
        } finally {
            File::deleteDirectory($work);
        }
    }

    /**
     * Cài plugin hoặc giao diện từ file ZIP. Plugin mới cài chưa được kích hoạt.
     *
     * @return array ['slug', 'name', 'version', 'old_version', 'replaced']
     */
    public static function install(string $zipPath, string $fileName, string $kind, bool $overwrite = false): array
    {
        $work = storage_path('app/updates/' . bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($work);

        try {
            static::extract($zipPath, $work . '/files');
            $source = static::findPackage($work . '/files', $kind);

            // File nằm ngay ở gốc gói thì lấy tên file ZIP. GitHub thêm tên nhánh vào sau tên thư mục
            $folder = $source === $work . '/files' ? pathinfo($fileName, PATHINFO_FILENAME) : basename($source);
            $folder = preg_replace('/-(main|master)$/', '', $folder);
            $slug = $kind === 'plugin' ? static::pluginSlug($source, $folder) : $folder;
            if (!is_plugin_slug($slug)) {
                throw new RuntimeException('Tên thư mục trong gói chỉ được có chữ không dấu, số, gạch ngang và gạch dưới.');
            }

            static::checkRequirements($source, $kind);
            static::checkSyntax($source);

            $target = base_path("bm-content/{$kind}s/{$slug}");
            $new = static::packageInfo($source, $kind, $slug);
            $old = is_dir($target) ? static::packageInfo($target, $kind, $slug) : null;
            if ($old && !$overwrite) {
                throw new RuntimeException("{$old['name']} đã có trên website (đang là bản {$old['version']}, file tải lên là bản {$new['version']}). Muốn thay thì chọn ô \"Thay bản đang có\" rồi tải lên lại.");
            }

            static::swap($source, $target, $kind === 'theme' ? "theme-{$slug}" : $slug);

            return $new + ['slug' => $slug, 'replaced' => (bool) $old, 'old_version' => $old['version'] ?? null];
        } finally {
            File::deleteDirectory($work);
        }
    }

    /** Thư mục chứa đủ các file bắt buộc: gốc của gói, hoặc sâu tối đa hai cấp */
    protected static function findPackage(string $root, string $kind): string
    {
        $level = [$root];
        for ($depth = 0; $depth <= 2; $depth++) {
            $found = array_filter($level, function ($dir) use ($kind) {
                foreach (self::REQUIRED[$kind] as $file) {
                    if (!is_file("{$dir}/{$file}")) return false;
                }
                return true;
            });

            if (count($found) > 1) {
                throw new RuntimeException('Gói có nhiều hơn một ' . ($kind === 'plugin' ? 'plugin' : 'giao diện') . '. Hãy nén và tải lên từng cái.');
            }
            if ($found) return reset($found);

            $level = array_merge([], ...array_map(fn ($dir) => File::directories($dir), $level));
        }

        throw new RuntimeException('Gói không phải là ' . ($kind === 'plugin' ? 'plugin' : 'giao diện') . ' hợp lệ, cần có file ' . implode(' và ', self::REQUIRED[$kind]) . '.');
    }

    /** Hệ thống nạp plugin theo tên thư mục, nên tên đó phải khớp với namespace trong mã */
    protected static function pluginSlug(string $source, string $folder): string
    {
        $info = json_decode(File::get($source . '/plugin.json'), true);
        preg_match('/^\s*namespace\s+BmContent\\\\Plugins\\\\(\w+)\s*;/mi', File::get($source . '/PluginServiceProvider.php'), $match);

        foreach ([$folder, $info['slug'] ?? null] as $slug) {
            if (is_plugin_slug($slug) && isset($match[1]) && strcasecmp(Str::studly($slug), $match[1]) === 0) {
                return $slug;
            }
        }

        throw new RuntimeException('Tên thư mục plugin không khớp với namespace trong PluginServiceProvider.php, nên hệ thống không nạp được plugin này.');
    }

    /** Bản PHP và bản core tối thiểu, khai báo bằng requires_php và requires_core trong plugin.json, version.json */
    public static function checkRequirements(string $source, string $kind): void
    {
        $file = $source . '/' . ['core' => 'version.json', 'plugin' => 'plugin.json', 'theme' => 'theme.json'][$kind];
        $info = is_file($file) ? json_decode(File::get($file), true) : [];

        foreach (['requires_php' => ['PHP', PHP_VERSION], 'requires_core' => ['BmAdmin', get_core_version()]] as $key => [$label, $current]) {
            $need = $info[$key] ?? null;
            if (is_scalar($need) && trim((string) $need) !== '' && version_compare($current, trim((string) $need), '<')) {
                throw new RuntimeException("Cần {$label} từ bản {$need} trở lên, website đang dùng bản {$current}, nên chưa thay đổi gì.");
            }
        }
    }

    /** File PHP lỗi cú pháp sẽ làm trắng cả website, nên kiểm tra trước khi cài */
    public static function checkSyntax(string $source): void
    {
        foreach (File::allFiles($source) as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());
            if (!str_ends_with($path, '.php') || str_ends_with($path, '.blade.php') || str_contains("/{$path}", '/vendor/')) continue;

            try {
                token_get_all($file->getContents(), TOKEN_PARSE);
            } catch (\ParseError $e) {
                throw new RuntimeException("File {$path} lỗi cú pháp ở dòng {$e->getLine()}, nên chưa thay đổi gì.");
            }
        }
    }

    protected static function packageInfo(string $dir, string $kind, string $slug): array
    {
        if ($kind !== 'theme') {
            $file = $dir . ($kind === 'core' ? '/version.json' : '/plugin.json');
            $info = is_file($file) ? json_decode(File::get($file), true) : [];
        } else {
            $css = is_file("{$dir}/style.css") ? File::get("{$dir}/style.css") : '';
            preg_match('/Theme Name:\s*(.+)/', $css, $name);
            preg_match('/Version:\s*(.+)/', $css, $version);
            $info = ['name' => $name[1] ?? null, 'version' => $version[1] ?? null];
        }

        $text = fn ($value, $default) => is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : $default;

        return ['name' => $text($info['name'] ?? null, $slug), 'version' => $text($info['version'] ?? null, $slug === '' ? '' : '1.0.0')];
    }

    protected static function download(string $url, string $path, ?string $sha256): void
    {
        $url  = preg_replace('#^http://#i', 'https://', trim($url));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || !in_array($host, static::allowedHosts(), true)) {
            throw new RuntimeException('Gói cập nhật không đến từ máy chủ được phép.');
        }

        // Không theo chuyển hướng, để máy chủ khác không chen vào được
        $response = Http::timeout(120)->withOptions(['allow_redirects' => false])->get($url);
        if (!$response->successful()) {
            throw new RuntimeException('Không thể tải gói cập nhật từ máy chủ.');
        }

        $body = $response->body();
        if (!hash_equals(strtolower((string) $sha256), hash('sha256', $body))) {
            throw new RuntimeException('Gói cập nhật không khớp mã kiểm tra.');
        }

        File::put($path, $body);
    }

    protected static function extract(string $zipPath, string $to): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('File không phải là ZIP hợp lệ.');
        }

        try {
            $bytes = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $bytes += $zip->statIndex($i)['size'] ?? 0;
                if ($i >= self::MAX_FILES || $bytes > self::MAX_BYTES) {
                    throw new RuntimeException('Gói quá lớn sau khi giải nén.');
                }

                $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if ($name === '' || $name[0] === '/' || str_contains($name, ':') || in_array('..', explode('/', $name), true)) {
                    throw new RuntimeException('Gói có đường dẫn không hợp lệ.');
                }
            }

            File::ensureDirectoryExists($to);
            if (!$zip->extractTo($to)) {
                throw new RuntimeException('Không thể giải nén gói.');
            }
        } finally {
            $zip->close();
        }
    }

    /** Thư mục cần cài nằm ngay trong gói, hoặc trong một thư mục bọc ngoài */
    protected static function findFolder(string $root, string $folder): string
    {
        foreach (array_merge([$root], File::directories($root)) as $dir) {
            if (is_dir($dir . '/' . $folder)) {
                return $dir . '/' . $folder;
            }
        }

        throw new RuntimeException("Gói cập nhật không có thư mục {$folder}.");
    }

    protected static function swap(string $source, string $target, string $name): void
    {
        $backups = storage_path('app/backups');
        File::ensureDirectoryExists($backups);

        // Chép sẵn bản mới cạnh bản cũ, để lúc đổi chỗ chỉ còn đổi tên
        $incoming = dirname($target) . '/.' . basename($target) . '-new';
        File::deleteDirectory($incoming);
        if (!File::copyDirectory($source, $incoming)) {
            File::deleteDirectory($incoming);
            throw new RuntimeException('Không thể ghi bản mới. Hãy kiểm tra quyền ghi của thư mục.');
        }

        // Chỉ thử website khi phần sắp thay đang được dùng
        $inUse = is_dir($target) && static::inUse($name);
        $before = $inUse ? SiteHealth::probe() : [];

        // Tên theo giây: vừa sao lưu xong mà đổi tiếp ngay thì chờ sang giây sau
        while (is_dir($backup = $backups . '/' . $name . '-' . date('Ymd-His'))) {
            usleep(200000);
        }
        if (is_dir($target) && !@rename($target, $backup)) {
            File::deleteDirectory($incoming);
            throw new RuntimeException('Không thể sao lưu bản cũ, nên chưa thay đổi gì.');
        }

        if (!@rename($incoming, $target)) {
            if (is_dir($backup)) {
                @rename($backup, $target); // Trả lại bản cũ
            }
            File::deleteDirectory($incoming);
            throw new RuntimeException('Không thể cài bản mới, đã trả lại bản cũ.');
        }

        static::resetOpcache();

        if ($page = SiteHealth::broken($before)) {
            // Đưa bản lỗi ra ngoài rồi trả bản cũ về
            if (@rename($target, $incoming) && @rename($backup, $target)) {
                File::deleteDirectory($incoming);
                static::resetOpcache();
                throw new RuntimeException("Bản mới làm trang {$page} báo lỗi, nên đã trả lại bản cũ. Chi tiết lỗi nằm trong file log.");
            }
            throw new RuntimeException("Bản mới làm trang {$page} báo lỗi và không tự trả lại được bản cũ. Bản cũ nằm ở storage/app/backups/" . basename($backup) . '.');
        }

        static::pruneBackups($backups, $name);
    }

    protected static function resetOpcache(): void
    {
        clearstatcache();
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    protected static function inUse(string $name): bool
    {
        if ($name === 'bm-admin') return true;

        return str_starts_with($name, 'theme-') ? 'theme-' . get_option('active_theme') === $name : is_plugin_active($name);
    }

    /**
     * Các bản cũ đang giữ, mới nhất trước
     *
     * @return array [['id', 'kind', 'slug', 'name', 'version', 'current', 'saved_at'], ...]
     */
    public static function backups(): array
    {
        $list = [];
        foreach (is_dir(storage_path('app/backups')) ? File::directories(storage_path('app/backups')) : [] as $dir) {
            if (!preg_match('/^(.+)-(\d{8}-\d{6})$/', basename($dir), $match)) continue;

            [$kind, $slug, $target] = static::backupTarget($dir, $match[1]);
            if (!$kind) continue;

            $info = static::packageInfo($dir, $kind, $slug);
            $list[] = [
                'id'       => basename($dir),
                'kind'     => $kind,
                'slug'     => $slug,
                'name'     => $kind === 'core' ? 'BmAdmin' : $info['name'],
                'version'  => $info['version'],
                'current'  => is_dir($target) ? static::packageInfo($target, $kind, $slug)['version'] : null,
                'saved_at' => \DateTime::createFromFormat('Ymd-His', $match[2])->format('d/m/Y H:i:s'),
                'stamp'    => $match[2],
            ];
        }
        usort($list, fn ($a, $b) => strcmp($b['stamp'], $a['stamp']));

        return $list;
    }

    /** Thay bản đang có bằng một bản cũ. Bản đang có cũng được giữ lại, nên đổi ý thì quay lại được */
    public static function restore(string $id): array
    {
        $found = current(array_filter(static::backups(), fn ($backup) => $backup['id'] === $id));
        if (!$found) {
            throw new RuntimeException('Bản cũ này không còn.');
        }

        $dir = storage_path('app/backups/' . $found['id']);
        $name = preg_replace('/-\d{8}-\d{6}$/', '', $found['id']);
        static::swap($dir, static::backupTarget($dir, $name)[2], $name);

        return $found;
    }

    /** @return array [loại, tên thư mục, nơi đặt] */
    protected static function backupTarget(string $dir, string $name): array
    {
        if ($name === 'bm-admin') {
            return is_file($dir . '/src/Core/AdminServiceProvider.php') ? ['core', $name, base_path('bm-admin')] : [null, null, null];
        }
        if (is_file($dir . '/plugin.json')) {
            return ['plugin', $name, plugin_path($name)];
        }
        if (str_starts_with($name, 'theme-') && is_file($dir . '/style.css')) {
            return ['theme', substr($name, 6), base_path('bm-content/themes/' . substr($name, 6))];
        }

        return [null, null, null];
    }

    protected static function pruneBackups(string $backups, string $name): void
    {
        $old = array_filter(
            File::directories($backups),
            fn ($dir) => preg_match('/^' . preg_quote($name, '/') . '-\d{8}-\d{6}$/', basename($dir))
        );
        rsort($old);

        foreach (array_slice($old, self::KEEP_BACKUPS) as $dir) {
            File::deleteDirectory($dir);
        }
    }
}
