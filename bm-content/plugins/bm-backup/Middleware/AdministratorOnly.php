<?php
namespace BmContent\Plugins\BmBackup\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;

/** Bản sao lưu và bộ cài chứa toàn bộ database của website, nên chỉ giao cho quản trị viên */
class AdministratorOnly
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(session('user_role') === 'administrator', 403, 'Chỉ quản trị viên được sao lưu và khôi phục website.');

        return $next($request);
    }
}
