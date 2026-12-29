<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Http;

/**
 * Website tự mở trang chủ và trang đăng nhập của chính nó, trước và sau khi đổi mã, để biết mã mới có làm hỏng trang không.
 */
class SiteHealth
{
    const PARAM = 'bm_health';
    const PATHS = ['/bm-login', '/'];

    /** Mã trả về của từng trang. Trang không gọi được thì là null, khi đó không kết luận gì */
    public static function probe(): array
    {
        // Lượt chạy từ dòng lệnh không biết địa chỉ website
        if (app()->runningInConsole()) return [];

        $result = [];
        foreach (self::PATHS as $path) {
            try {
                $result[$path] = Http::timeout(8)->connectTimeout(3)
                    ->withoutVerifying() // Tự gọi chính mình, máy thử thường dùng chứng chỉ tự ký
                    ->withOptions(['allow_redirects' => false])
                    ->withHeaders(['User-Agent' => 'BmAdmin health check bot', 'Cache-Control' => 'no-cache'])
                    ->get(request()->root() . $path, [self::PARAM => bin2hex(random_bytes(4))])
                    ->status();
            } catch (\Throwable $e) {
                // Máy chủ chỉ nhận một lượt mỗi lúc (php artisan serve) thì các trang sau cũng không gọi được
                $result[$path] = null;
                break;
            }
        }

        return $result;
    }

    /** Trang trước đó còn chạy mà bây giờ báo lỗi 5xx */
    public static function broken(array $before): ?string
    {
        if (!array_filter($before)) return null;

        foreach (static::probe() as $path => $status) {
            if ($status >= 500 && isset($before[$path]) && $before[$path] < 500) {
                return $path;
            }
        }

        return null;
    }
}
