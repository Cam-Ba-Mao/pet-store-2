<?php
namespace BmAdmin\Core\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Services\Scheduler;
use Closure;
use Illuminate\Http\Request;

/** Đăng các bài đã tới giờ hẹn trước khi trả trang cho người xem */
class PublishScheduledMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        try {
            Scheduler::publishDue();
        } catch (\Throwable $e) {
            report($e);
        }

        return $next($request);
    }
}
