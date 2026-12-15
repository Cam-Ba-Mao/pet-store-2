<?php 
namespace BmAdmin\Core\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Support\Facades\Session;
use BmAdmin\Modules\User\Models\BmUser;
use BmAdmin\Core\Services\BmAuth;

class CheckUserSessionMiddleware
{
    // Đa phiên
    public function handle($request, Closure $next)
    {
        $sessionId = session('session_id');

        if (!BmAuth::check() || !$sessionId) {
            return $next($request);
        }

        $user = BmAuth::user();

        if (!$user) {
            session()->flush();
            return redirect(url('bm-login'))->with('error', 'Người dùng không tồn tại.');
        }

        // Lấy danh sách các phiên hợp lệ
        $sessionList = json_decode($user->getMeta('session_ids', '[]'), true);

        // Kiểm tra phiên hiện tại có hợp lệ không
        $sessionExists = collect($sessionList)->contains('id', $sessionId);

        if (!$sessionExists) {
            session()->flush();
            return redirect(url('bm-login'))->with('error', 'Phiên đăng nhập không còn hợp lệ.');
        }

        return $next($request);
    }
}