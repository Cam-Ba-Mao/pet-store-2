<?php
namespace BmContent\Plugins\BmSEO\Middlewares;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use BmContent\Plugins\BmSEO\Models\NotFoundLogModel;

class Log404Middleware
{
    public function handle(Request $request, Closure $next)
    {
        // 1. Cho request đi tới Controller/Route handler xử lý trước
        $response = $next($request);

        // 2. Chỉ ghi log khi HTTP Status Code là 404
        if ($response->getStatusCode() === 404) {
            // Bỏ qua các URL admin, login, ajax hoặc file tĩnh
            if ($request->is('bm-admin*') || $request->is('bm-login*') || $request->is('bm-ajax*')) {
                return $response;
            }

            $path = ltrim($request->path(), '/');

            // Bỏ qua nếu URL quá dài gây lỗi database
            if (strlen($path) > 1000) {
                return $response; // Không log lại các URL quá dài bất thường
            }

            // Bỏ qua file tĩnh
            if (preg_match('#\.(css|js|woff2?|ttf|eot|svg|png|jpg|jpeg|webp|ico|m3u8|mp4|pdf|txt|xml)$#i', $path)) {
                return $response;
            }

            // Bỏ qua các URL dạng WP cũ hoặc feed/embed không cần thiết
            if (preg_match('#(wp-json|wp-admin|wp-content|/feed$|/embed$)#i', $path)) {
                return $response;
            }

            $ip = $request->ip();
            $ua = substr($request->header('User-Agent', ''), 0, 500);

            // Tùy chọn: Lọc bỏ Bot rác (chỉ giữ lại người dùng thật + Googlebot/Bingbot)
            if (function_exists('is_bot') && is_bot($ua)) {
                $isImportantBot = preg_match('/(Googlebot|bingbot|facebookexternalhit|ZaloBot)/i', $ua);
                
                if (!$isImportantBot) {
                    return $response; // Bỏ qua tất cả Bot rác khác (Amazon, MJ12, Baidu, Ahrefs...)
                }
            }

            // Giới hạn tần suất lưu vết (Chống Spam / Rate Limit)
            RateLimiter::attempt(
                'log-404:' . $ip . ':' . md5($path),
                3, // Tối đa 3 lần trong 60s cho cùng 1 IP + URL
                function () use ($path, $ip, $ua) {
                    $log = NotFoundLogModel::where('url', $path)->first();

                    if ($log) {
                        $log->increment('hit_count');
                        $log->update([
                            'ip_address' => $ip,
                            'user_agent' => $ua,
                        ]);
                    } else {
                        NotFoundLogModel::create([
                            'url'        => $path,
                            'ip_address' => $ip,
                            'user_agent' => $ua,
                            'hit_count'  => 1,
                        ]);
                    }
                },
                60
            );
        }

        return $response;
    }
}