<?php 
namespace BmContent\Plugins\BmOptimize\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;
use BmAdmin\Core\Services\BmAuth;

class BmPageCache
{
    public function handle(Request $request, Closure $next)
    {
        // ❌ 1. URL bị loại trừ cache trong cài đặt
        if (bm_cache_is_excluded($request)) {
            return $next($request)->header('X-BM-Cache', 'EXCLUDED');
        }

        // ⚡ 2. ĐẶT Ở ĐÂY: Nếu là User/Admin đăng nhập -> Trả về response luôn và CẤM Trình duyệt lưu Cache
        if (BmAuth::check() || !empty($_COOKIE['bm_remember']) || !empty($_COOKIE['bm_rfm_access_token'])) {
            $response = $next($request);
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            return $response->header('X-BM-Cache', 'BYPASS-AUTH');
        }

        // ❌ 3. Kiểm tra xem Request này có thỏa mãn điều kiện tạo/đọc Cache không
        if (!$this->shouldCache($request)) {
            return $next($request)->header('X-BM-Cache', 'SKIPPED');
        }

        $cacheFile = bm_page_cache_file($request);

        // ✅ 4. Có cache & CHƯA hết hạn → trả file cache cho KHÁCH
        if (file_exists($cacheFile) && !bm_page_cache_expired($cacheFile)) {
            return response()->file($cacheFile, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'X-BM-Cache'   => 'HIT'
            ]);
        }

        // ❌ 5. Cache hết hạn → xóa
        if (file_exists($cacheFile)) {
            unlink($cacheFile);
        }

        // 👉 6. Render page cho KHÁCH (Lần đầu tiên vào trang)
        $response = $next($request);

        // ❌ Nếu shortcode Form hoặc controller yêu cầu không cache
        if (config('bm_no_cache') || $response->headers->get('X-BM-No-Cache')) {
            return $response->header('X-BM-Cache', 'BYPASS');
        }

        // ❌ Chỉ cache HTML status 200
        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        $contentType = $response->headers->get('Content-Type') ?? '';
        if (!str_contains($contentType, 'text/html')) {
            return $response;
        }

        // 👉 7. Lưu file cache cho KHÁCH
        if (!is_dir(bm_page_cache_dir())) {
            mkdir(bm_page_cache_dir(), 0755, true);
        }

        file_put_contents($cacheFile, $response->getContent());

        return $response->header('X-BM-Cache', 'MISS');
    }

    protected function shouldCache(Request $request)
    {
        // ❌ KHÔNG cache nếu trang có chứa Shortcode Form
        if (config('bm_no_cache')) return false;

        if (!bm_page_cache_enabled()) return false;
        if (!$request->isMethod('GET')) return false;

        // ❌ KHÔNG cache nếu session đang có flash error/success
        if (session()->has('errors') || session()->has('success')) {
            return false;
        }

        // ❌ KHÔNG cache nếu URL hiện tại nằm trong danh sách bài/trang đã được Unlock
        $unlocked = session('unlocked_posts', []);
        if (!empty($unlocked)) {
            if (config('is_single') || config('is_page')) {
                $currentId = config('current_post_id') ?? config('current_page_id');
                $type = config('is_page') ? 'page' : 'post';
                
                if (isset($unlocked[$type . '_' . $currentId])) {
                    return false;
                }
            }
        }

        // ❌ URL bị loại trừ
        if (bm_cache_is_excluded($request)) return false;
        
        // Không cache URL có query string
        if ($request->getQueryString()) return false;

        // ❌ Bỏ qua các đường dẫn Admin / Ajax
        if ($request->is('bm-ajax') || $request->is('bm-ajax/*')) return false;
        if ($request->is('bm-admin') || $request->is('bm-admin/*')) return false;
        if ($request->ajax()) return false;

        // ❌ Kiểm tra lại lần nữa phòng trường hợp gọi trực tiếp
        if (BmAuth::check()) return false;
        if (!empty($_COOKIE['bm_remember'])) return false;
        if (!empty($_COOKIE['bm_rfm_access_token'])) return false;

        return true;
    }
}