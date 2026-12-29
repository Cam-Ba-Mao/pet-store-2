<?php
namespace BmContent\Plugins\BmRelease\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;

/** Gói phát hành chứa toàn bộ mã nguồn và sẽ chạy trên website khác, nên không giao cho vai trò khác */
class AdministratorOnly
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(session('user_role') === 'administrator', 403, 'Chỉ quản trị viên được phát hành bản cập nhật.');

        return $next($request);
    }
}
