<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Options\Models\SmtpModel;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;

/**
 * Chế độ khôi phục, giống WordPress: plugin làm sập trang thì quản trị viên nhận email có liên kết riêng.
 * Ai mở liên kết đó thì riêng trình duyệt của họ không nạp plugin lỗi, nên vào tắt được. Khách vẫn thấy như cũ.
 * Không tự tắt plugin cho mọi người, vì như vậy người lạ có thể cố tình gây lỗi để tắt plugin bảo mật.
 *
 * Dùng file thay cho database và cache, vì phần này chạy cả khi website đang hỏng.
 */
class RecoveryMode
{
    const COOKIE = 'bm_recovery';
    const PARAM  = 'bm_recovery';
    const LINK_HOURS = 24;

    protected static bool $loading = true;

    protected static ?bool $active = null;

    /** Theo dõi lỗi của plugin. Gọi trước khi nạp plugin */
    public static function init(): void
    {
        app()->afterResolving(ExceptionHandler::class, fn ($handler) => static::watch($handler));
        if (app()->resolved(ExceptionHandler::class)) {
            static::watch(app(ExceptionHandler::class));
        }

        // Từ lúc tìm route trở đi thì mọi plugin đã nạp xong
        app('events')->listen(\Illuminate\Routing\Events\Routing::class, function () {
            static::$loading = false;
        });

        static::enter();
    }

    protected static function watch($handler): void
    {
        if (method_exists($handler, 'reportable')) {
            $handler->reportable(function (\Throwable $e) {
                static::record($e);
            });
        }
    }

    /** Lượt truy cập này đang ở chế độ khôi phục */
    public static function active(): bool
    {
        if (static::$active !== null) return static::$active;
        if (app()->runningInConsole()) return static::$active = false;

        $cookie = request()->cookies->get(self::COOKIE);

        return static::$active = is_string($cookie) && static::validToken($cookie);
    }

    /** Plugin không nạp trong lượt truy cập này */
    public static function skips(string $slug): bool
    {
        return static::active() && isset(static::errors()[$slug]);
    }

    /** Các plugin đang lỗi: [slug => ['message', 'time']] */
    public static function errors(): array
    {
        return static::read()['errors'] ?? [];
    }

    public static function forget(string $slug): void
    {
        if (!isset(static::errors()[$slug])) return;

        static::write(function ($data) use ($slug) {
            unset($data['errors'][$slug]);
            return $data;
        });
    }

    /** Hủy mọi liên kết khôi phục và quên các lỗi đã ghi */
    public static function exit(): void
    {
        static::write(fn () => []);
        static::sendCookie('', time() - 3600);
        static::$active = false;
    }

    /** Tạo liên kết khôi phục mới. Liên kết cũ vẫn dùng được tới khi hết hạn */
    public static function link(): string
    {
        $token = bin2hex(random_bytes(32));
        static::write(function ($data) use ($token) {
            $links = array_filter($data['links'] ?? [], fn ($expires) => $expires > time());
            $data['links'] = array_slice($links, -4, null, true) + [hash('sha256', $token) => time() + self::LINK_HOURS * 3600];
            return $data;
        });

        return static::site() . '/bm-login?' . self::PARAM . '=' . $token;
    }

    /** Chỉ dùng tên miền của lượt truy cập khi đã khai báo trong cài đặt, vì người gây lỗi có thể giả tên miền để nhận được liên kết */
    protected static function site(): string
    {
        $sites = array_filter([(string) get_option('siteurl'), (string) config('app.url')]);
        $hosts = array_map(fn ($site) => strtolower((string) parse_url($site, PHP_URL_HOST)), $sites);

        if (!app()->runningInConsole() && in_array(strtolower(request()->getHost()), $hosts, true)) {
            return rtrim(request()->root(), '/');
        }

        return rtrim((string) reset($sites), '/');
    }

    /** Một dòng mô tả lỗi, không lộ đường dẫn trên máy chủ */
    public static function describe(\Throwable $e): string
    {
        $text = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $e->getMessage());
        $file = ltrim(str_replace([base_path(), '\\'], ['', '/'], $e->getFile()), '/');

        return mb_substr($text, 0, 300) . " ({$file}, dòng {$e->getLine()})";
    }

    /** Mở website bằng liên kết khôi phục thì đổi sang cookie, rồi bỏ mã khỏi thanh địa chỉ */
    protected static function enter(): void
    {
        if (app()->runningInConsole()) return;

        $token = request()->query(self::PARAM);
        if (!is_string($token) || !static::validToken($token)) return;

        static::sendCookie($token, static::read()['links'][hash('sha256', $token)]);
        header('Location: ' . request()->getBaseUrl() . '/bm-login', true, 302);
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        exit;
    }

    protected static function validToken(string $token): bool
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) return false;

        return (static::read()['links'][hash('sha256', $token)] ?? 0) > time();
    }

    /** Đặt cookie trực tiếp, vì phần này chạy trước khi Laravel giải mã cookie của nó */
    protected static function sendCookie(string $value, int $expires): void
    {
        if (headers_sent()) return;

        setcookie(self::COOKIE, $value, [
            'expires' => $expires, 'path' => '/', 'secure' => request()->isSecure(), 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }

    protected static function record(\Throwable $e): void
    {
        // Lượt tự kiểm tra sau khi đổi mã: SiteHealth sẽ tự trả lại bản cũ, không cần báo
        if (request()->has(SiteHealth::PARAM)) return;

        try {
            $slug = static::pluginOf($e);
            if (!$slug || !static::locksAdmin($e) || !is_plugin_active($slug)) return;

            $known = static::errors()[$slug] ?? null;
            $message = static::describe($e);

            // Trang có thể bị mở liên tục: cùng một plugin chỉ gửi một email mỗi ngày
            $send = !app()->runningInConsole() && !static::active() && ($known['mailed'] ?? 0) < time() - 86400;
            if ($known && !$send && $known['message'] === $message) return;

            static::write(function ($data) use ($slug, $message, $send, $known) {
                $data['errors'][$slug] = [
                    'message' => $message, 'time' => time(), 'mailed' => $send ? time() : ($known['mailed'] ?? 0),
                ];
                return $data;
            });

            if ($send) static::mail($slug, $message);
        } catch (\Throwable $ignored) {
            // Phần ghi nhận lỗi không được che mất lỗi gốc
        }
    }

    /** Lỗi trong mã, xảy ra lúc nạp plugin hoặc trong trang quản trị, nên quản trị viên không vào tắt được */
    protected static function locksAdmin(\Throwable $e): bool
    {
        if (!$e instanceof \Error && !static::$loading) return false;
        // Mất kết nối database không phải lỗi của plugin
        if ($e instanceof \PDOException) return false;

        return static::$loading || request()->is('bm-admin', 'bm-admin/*', 'bm-login', 'bm-login/*');
    }

    protected static function pluginOf(\Throwable $e): ?string
    {
        $root = str_replace('\\', '/', plugin_path()) . '/';
        $files = array_merge([$e->getFile()], array_column($e->getTrace(), 'file'));

        foreach ($files as $file) {
            $file = str_replace('\\', '/', $file);
            if (stripos($file, $root) === 0) {
                return explode('/', substr($file, strlen($root)))[0];
            }
        }

        return null;
    }

    protected static function mail(string $slug, string $message): void
    {
        $to = get_option('admin_email');
        if (!$to) return;

        // Lỗi có thể xảy ra trước bước đưa cấu hình SMTP vào Laravel
        SmtpModel::first()?->applyToMailer();

        $name = get_plugin_info($slug)['name'] ?? $slug;
        $site = static::site();
        $body = "Website {$site} đang gặp lỗi do plugin {$name}.\n\n"
            . "Lỗi: {$message}\n\n"
            . "Mở liên kết sau để vào trang quản trị mà không nạp plugin lỗi, rồi tắt hoặc cập nhật plugin đó:\n"
            . static::link() . "\n\n"
            . 'Liên kết dùng được trong ' . self::LINK_HOURS . " giờ. Đừng chuyển email này cho người khác.\n"
            . "Nếu có quyền chạy lệnh trên máy chủ, có thể tắt plugin bằng: php artisan bm:plugin off {$slug}\n";

        Mail::raw($body, fn ($mail) => $mail->to($to)->subject("Website gặp lỗi do plugin {$name}"));
    }

    protected static function path(): string
    {
        return storage_path('app/bm-recovery.json');
    }

    protected static function read(): array
    {
        $file = static::path();

        return is_file($file) ? (json_decode((string) @file_get_contents($file), true) ?: []) : [];
    }

    protected static function write(callable $change): void
    {
        File::ensureDirectoryExists(dirname(static::path()));
        $handle = fopen(static::path(), 'c+');
        if (!$handle) return;

        try {
            flock($handle, LOCK_EX);
            $data = $change(json_decode((string) stream_get_contents($handle), true) ?: []);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
