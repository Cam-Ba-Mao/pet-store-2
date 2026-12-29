<?php
namespace BmContent\Plugins\BmBackup\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Bộ cài website: một file ZIP và một file install_ten_web_ngay_thang_nam.php.
 * Đóng gói chia thành nhiều lượt ngắn do trình duyệt gọi, không cần hàng đợi và không quá giờ của hosting.
 */
class SitePackage
{
    const SECONDS = 6;

    /** Thư mục ở gốc thuộc về bm-admin. Thư mục khác là của dự án khác, chỉ kèm khi được chọn */
    const FOLDERS = ['app', 'bm-admin', 'bm-content', 'bootstrap', 'cache', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'storage', 'tests', 'uploads', 'vendor'];

    /** Dữ liệu tạm, nhật ký, khóa và thứ chỉ dùng trên máy lập trình */
    const EXCLUDE = [
        '#(^|/)(node_modules|\.git|\.idea|\.vscode|\.svn)/#',
        '#(^|/)(\.DS_Store|Thumbs\.db)$#i',
        '#\.log$#i',
        '#^\.env(?!\.example$)#',
        '#^(ssl)/#',
        '#^(install_[^/]*\.php|[^/]*\.(zip|sql|gz|rar|7z))$#i',
        '#^cache/thumbs/.#',
        '#^bootstrap/cache/(config|routes[^/]*|events)\.php$#',
        '#^storage/app/(backups|bm-installer|updates)/.#',
        '#^storage/app/bm-recovery\.json$#',
        '#^storage/(bm-cache|debugbar|logs)/(?!\.gitignore$).#',
        '#^storage/framework/(cache|sessions|views|testing)/(?!(data/)?(\.gitignore)?$).#',
        '#\.restore_(new|old)_#',
    ];

    public static function path(string $file = ''): string
    {
        return storage_path('app/bm-installer' . ($file !== '' ? "/{$file}" : ''));
    }

    public static function all(): array
    {
        $list = [];
        foreach (glob(static::path('*/state.json')) ?: [] as $file) {
            $state = json_decode((string) File::get($file), true);
            if (is_array($state)) $list[] = $state;
        }
        usort($list, fn ($a, $b) => $b['created'] <=> $a['created']);

        return $list;
    }

    public static function find(string $id): ?array
    {
        if (!preg_match('/^[a-f0-9]{16}$/', $id)) return null;
        $file = static::path("{$id}/state.json");
        $state = is_file($file) ? json_decode((string) File::get($file), true) : null;

        return is_array($state) ? $state : null;
    }

    public static function zipPath(array $state): string
    {
        return static::path("{$state['id']}/{$state['zip']}");
    }

    public static function installerName(array $state): string
    {
        return "install_{$state['slug']}_{$state['date']}.php";
    }

    /** Thư mục ở gốc website không thuộc bm-admin */
    public static function otherFolders(): array
    {
        $folders = array_map('basename', glob(base_path('*'), GLOB_ONLYDIR) ?: []);

        return array_values(array_diff($folders, self::FOLDERS, ['node_modules', 'ssl']));
    }

    public static function create(string $name, array $folders): array
    {
        if (!is_file(base_path('.env'))) {
            throw new RuntimeException('Không tìm thấy file .env nên chưa tạo được bộ cài.');
        }

        $slug = Str::limit(Str::slug($name, '_'), 60, '') ?: 'website';
        $id = bin2hex(random_bytes(8));
        $date = now()->format('d_m_Y');
        $state = [
            'id' => $id,
            'name' => $name,
            'slug' => $slug,
            'date' => $date,
            'created' => time(),
            // File ZIP nằm trên hosting trong lúc cài. Tên khó đoán để người lạ không tải được database
            'zip' => "{$slug}_{$date}_" . bin2hex(random_bytes(8)) . '.zip',
            'code' => implode('-', str_split(strtoupper(bin2hex(random_bytes(6))), 4)),
            'folders' => array_values(array_intersect($folders, static::otherFolders())),
            'urls' => static::urls(),
            'phase' => 'scan',
            'tables' => [], 'table' => 0, 'cursor' => null, 'started' => false, 'sql' => 0,
            'files' => 0, 'list' => 0, 'size' => 0, 'index' => 0, 'count' => 0,
            'skipped' => [],
        ];

        File::ensureDirectoryExists(static::path($id));
        static::save($state);

        return $state;
    }

    public static function delete(array $state): void
    {
        File::deleteDirectory(static::path($state['id']));
    }

    /** Làm tiếp trong vài giây rồi trả về trạng thái mới */
    public static function step(string $id): array
    {
        $lock = fopen(static::path("{$id}/lock"), 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Bộ cài này đang được xử lý ở một cửa sổ khác.');
        }

        try {
            @set_time_limit(300);
            $state = static::find($id);
            $until = microtime(true) + self::SECONDS;
            match ($state['phase']) {
                'scan' => static::scan($state),
                'database' => static::database($state, $until),
                'files' => static::files($state, $until),
                default => null,
            };
            static::save($state);

            return $state;
        } finally {
            fclose($lock);
        }
    }

    public static function progress(array $state): array
    {
        [$percent, $message] = match ($state['phase']) {
            'scan' => [1, 'Đang tìm các file cần đóng gói'],
            'database' => [5 + (int) (15 * $state['table'] / max(1, count($state['tables']))), "Đang xuất database, bảng {$state['table']} trên " . count($state['tables'])],
            'files' => [20 + (int) (79 * $state['count'] / max(1, $state['files'])), 'Đang đóng gói ' . number_format($state['count'], 0, ',', '.') . ' trên ' . number_format($state['files'], 0, ',', '.') . ' file'],
            default => [100, 'Đã tạo xong bộ cài'],
        };

        return ['done' => $state['phase'] === 'done', 'percent' => $percent, 'message' => $message];
    }

    protected static function scan(array &$state): void
    {
        $root = str_replace('\\', '/', base_path());
        $allowed = array_merge(self::FOLDERS, $state['folders']);
        $relative = fn ($file) => substr(str_replace('\\', '/', $file->getPathname()), strlen($root) + 1);

        $iterator = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            function ($file) use ($relative, $allowed, &$state) {
                $path = $relative($file);
                $isDir = $file->isDir();
                if ($isDir && !str_contains($path, '/') && !in_array($path, $allowed, true)) return false;
                foreach (self::EXCLUDE as $pattern) {
                    if (preg_match($pattern, $path . ($isDir ? '/' : ''))) return false;
                }
                // Thư mục liên kết không được đi vào, nên phải báo ra thay vì thiếu dữ liệu mà không ai biết
                if ($isDir && ($file->isLink() || !$file->isReadable())) {
                    $state['skipped'][] = "Thư mục {$path}: " . ($file->isLink() ? 'là liên kết tới nơi khác' : 'không có quyền đọc');
                    return false;
                }
                return true;
            }
        ), \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD);

        $list = fopen(static::path("{$state['id']}/files.txt"), 'wb');
        $top = [];
        foreach ($iterator as $file) {
            if (!$file->isFile()) continue;
            $path = $relative($file);
            if (fwrite($list, $path . "\n") === false) throw new RuntimeException('Không ghi được danh sách file. Có thể ổ đĩa đã đầy.');
            $top[explode('/', $path)[0]] = true;
            $state['files']++;
        }
        fclose($list);

        // Database, .env và danh sách file cũng nằm trong gói
        $state['files'] += 2;
        $state['top'] = array_map('strval', array_keys($top));

        $dumper = new DatabaseDumper();
        try {
            $state['tables'] = $dumper->tables();
        } finally {
            $dumper->close();
        }
        $state['phase'] = 'database';
    }

    protected static function database(array &$state, float $until): void
    {
        $file = fopen(static::path("{$state['id']}/database.sql"), 'c+b');
        ftruncate($file, $state['sql']);
        fseek($file, $state['sql']);
        $dumper = new DatabaseDumper();

        try {
            while (isset($state['tables'][$state['table']]) && microtime(true) < $until) {
                $table = $state['tables'][$state['table']];
                if (!$state['started']) {
                    $dumper->write($file, $dumper->structure($table));
                    $state['started'] = true;
                }
                $state['cursor'] = $dumper->rows($file, $table, $state['cursor']);
                if ($state['cursor'] === null) {
                    $state['table']++;
                    $state['started'] = false;
                }
            }
        } finally {
            $dumper->close();
        }

        $state['sql'] = ftell($file);
        fclose($file);
        if (!isset($state['tables'][$state['table']])) $state['phase'] = 'files';
    }

    protected static function files(array &$state, float $until): void
    {
        $dir = static::path($state['id']);
        $path = static::zipPath($state);
        $zip = new ZipAppender($path, $state['size'], $state['index'], $state['count'] - count(static::unreadable($state)));

        // Database và .env đứng đầu để bộ cài lấy ra trước
        if ($state['count'] === 0) {
            File::put("{$dir}/env", static::environment());
            foreach (['database.sql', 'env'] as $file) {
                if ($error = $zip->addFile("{$dir}/{$file}", "bm-installer/{$file}")) throw new RuntimeException("File {$file} {$error}.");
                $state['count']++;
            }
        }

        $list = fopen("{$dir}/files.txt", 'rb');
        fseek($list, $state['list']);
        while (microtime(true) < $until && ($line = fgets($list)) !== false) {
            $name = rtrim($line, "\n");
            if ($error = $zip->addFile(base_path($name), $name)) $state['skipped'][] = "{$name}: {$error}";
            $state['count']++;
        }
        $state['list'] = ftell($list);
        fclose($list);

        if ($state['count'] < $state['files']) {
            [$state['size'], $state['index']] = [$zip->size, $zip->indexSize];
            $zip->close();
            return;
        }

        $state['size'] = $zip->finish($path);
        static::verify($path, $state);
        File::delete(["{$dir}/database.sql", "{$dir}/env", "{$dir}/files.txt"]);
        $state['phase'] = 'done';
    }

    /** Các file đã đếm nhưng không có trong gói */
    protected static function unreadable(array $state): array
    {
        return array_filter($state['skipped'], fn ($line) => !str_starts_with($line, 'Thư mục '));
    }

    protected static function verify(string $path, array $state): void
    {
        $zip = new \ZipArchive();
        $expected = $state['files'] - count(static::unreadable($state));
        if ($zip->open($path) !== true || $zip->numFiles !== $expected || $zip->statName('bm-installer/database.sql')['size'] !== $state['sql']) {
            throw new RuntimeException('File ZIP vừa tạo bị lỗi. Hãy xóa và tạo lại.');
        }
        $zip->close();
    }

    /** Cấu hình cho website mới, không có thông tin database của website này */
    protected static function environment(): string
    {
        $lines = preg_split('/\r\n|\r|\n/', File::get(base_path('.env')));
        $drop = '/^\s*(export\s+)?(DB_\w+|APP_ENV|APP_DEBUG|APP_URL|ASSET_URL|SESSION_DOMAIN|SESSION_SECURE_COOKIE)\s*=/';

        return implode("\n", array_filter($lines, fn ($line) => !preg_match($drop, $line)));
    }

    /** Địa chỉ của website này đang nằm trong bài viết và cài đặt */
    protected static function urls(): array
    {
        $urls = [];
        foreach ([request()->root(), config('app.url'), get_option('siteurl')] as $url) {
            $parts = parse_url(trim((string) $url));
            if (empty($parts['host'])) continue;
            $urls[] = strtolower($parts['host']) . (isset($parts['port']) ? ":{$parts['port']}" : '') . rtrim($parts['path'] ?? '', '/');
        }

        return array_values(array_unique($urls));
    }

    /** Nội dung file cài đặt, đã gắn thông tin của đúng gói ZIP này */
    public static function installer(array $state): string
    {
        $platform = base_path('vendor/composer/platform_check.php');
        preg_match('/PHP_VERSION_ID >= (\d+)/', is_file($platform) ? File::get($platform) : '', $php);

        $config = [
            'site' => $state['name'],
            'created' => date('d/m/Y H:i', $state['created']),
            'zip' => $state['zip'],
            'size' => $state['size'],
            // Mã có 48 bit ngẫu nhiên. Băm chậm để người có file này cũng không dò ngược được
            'code' => password_hash(str_replace('-', '', $state['code']), PASSWORD_BCRYPT, ['cost' => 11]),
            'php' => (int) ($php[1] ?? 80200),
            'urls' => $state['urls'],
            'tables' => array_column(array_filter($state['tables'], fn ($t) => !$t['view']), 'name'),
            'top' => $state['top'],
            'sql' => $state['sql'],
            'files' => $state['files'],
        ];

        return str_replace("'%CONFIG%'", var_export($config, true), File::get(dirname(__DIR__) . '/installer/installer.php.txt'));
    }

    protected static function save(array $state): void
    {
        $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        File::replace(static::path("{$state['id']}/state.json"), $json);
    }
}
