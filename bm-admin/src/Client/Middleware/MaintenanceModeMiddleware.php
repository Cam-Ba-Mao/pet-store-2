<?php
namespace BmAdmin\Client\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;
use BmAdmin\Core\Services\BmAuth;

class MaintenanceModeMiddleware
{    
    public function handle(Request $request, Closure $next)
    {
        $isMaintenance = get_option('maintenance') == '1';
        $pass = (string) get_option('maintenance_pass');   
        
        if (BmAuth::check()) {
            return $next($request);
        }

        // ✅ Bỏ qua xác nhận/hủy email, hoặc Zalo connect (song ngữ)
        if (
            (
                ($request->is('tai-khoan') || $request->is('en/my-account'))
                && in_array($request->query('action'), ['confirm-email', 'cancel-email', 'connect-zalo'])
            )
            || $request->is('zalo*')
        ) {
            return $next($request);
        }

        // Bỏ qua nếu là trang admin hoặc login
        if (
            $request->is('bm-admin/*') || 
            $request->is('bm-admin') || 
            $request->is('bm-login') || 
            $request->is('bm-login/*') || 
            $request->is('bm-logout') || 
            $request->is('bm-ajax') || 
            $request->is('zalo') ||
            $request->is('zalo/*') ||
            $request->is('dang-nhap')
        ) {
            return $next($request);
        }

        // Nếu không bảo trì, cho qua luôn
        if (!$isMaintenance) {
            return $next($request);
        }

        // Nếu đã có cookie hợp lệ
        if ($pass !== '' && hash_equals($pass, (string) $request->cookie('bm_maintenance'))) {
            return $next($request);
        }

        // Nếu là truy cập POST đến /
        if ($request->isMethod('post') && $request->is('/')) {
            if ($pass !== '' && hash_equals($pass, (string) $request->input('password_protected_pwd'))) {
                // Set cookie 1 ngày và redirect về /
                return redirect('/')
                    ->withCookie(cookie('bm_maintenance', $pass, 60 * 24))
                    ->header('X-BM-No-Cache', '1');

            } else {
                return response(view('admin::layouts.maintenance', ['error' => 'Sai mật khẩu']));
            }
        }

        // Nếu đang ở trang /
        if ($request->is('/')) {
            return response(view('admin::layouts.maintenance'))->header('X-BM-No-Cache', '1');
        }

        // Nếu truy cập trang khác => redirect về /
        return redirect('/')->header('X-BM-No-Cache', '1');
    }

}