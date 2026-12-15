<?php
namespace BmContent\Plugins\BmSEO\Middlewares;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;
use BmContent\Plugins\BmSEO\Models\RedirectModel;

class RedirectMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // 1. Bỏ qua các request trong Admin, Login hoặc AJAX
        if ($request->is('bm-admin*') || $request->is('bm-login*') || $request->is('bm-ajax*')) {
            return $next($request);
        }

        $path = ltrim($request->path(), '/');

        // Bỏ qua các file static (CSS, JS, hình ảnh...)
        if (preg_match('#\.(css|js|woff2?|ttf|eot|svg|png|jpg|jpeg|webp)$#i', $path)) {
            return $next($request);
        }

        // 2. KIỂM TRA ĐIỀU HƯỚNG TRƯỚC KHI RENDER TRANG
        // Tìm bản ghi redirect đang ACTIVE trong DB
        $redirect = RedirectModel::where('old_url', $path)->first();

        if ($redirect) {
            // Tăng hit_count
            $redirect->increment('hit_count');

            // Nếu đang kích hoạt -> CHUYỂN HƯỚNG NGAY LẬP TỨC (Không gọi $next($request))
            if ($redirect->is_active) {
                $redirectResponse = redirect($redirect->new_url, $redirect->status_code);

                // Header chống cache
                $redirectResponse->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
                $redirectResponse->headers->set('Pragma', 'no-cache');
                $redirectResponse->headers->set('Expires', 'Wed, 11 Jan 1984 05:00:00 GMT');
                $redirectResponse->headers->set('Access-Control-Allow-Origin', '*');

                return $redirectResponse;
            }
        }

        // 3. Cho request đi tiếp tới Controller / Route handler
        return $next($request);
    }
}