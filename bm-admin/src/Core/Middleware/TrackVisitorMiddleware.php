<?php
namespace BmAdmin\Core\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Carbon\Carbon;
use BmAdmin\Modules\Dashboard\Models\StatisticsVisit;
use BmAdmin\Modules\Dashboard\Models\StatisticsVisitor;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class TrackVisitorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->shouldTrack($request)) {
            try {
                $this->track($request);
            } catch (\Throwable $e) {
                // Lỗi thống kê (chưa có bảng, mất kết nối chớp nhoáng...) không được làm hỏng trang
            }
        }

        return $next($request);
    }

    /**
     * Chỉ đếm lượt xem trang ngoài website: bỏ qua trang quản trị, AJAX và file tĩnh bị thiếu.
     */
    protected function shouldTrack(Request $request): bool
    {
        return $request->isMethod('GET')
            && !$request->ajax()
            && !$request->is('bm-admin', 'bm-admin/*', 'bm-login', 'bm-login/*', 'bm-logout', 'bm-ajax', 'refresh-csrf', 'vnpay-ipn')
            && !preg_match('#\.(css|js|map|json|txt|xml|woff2?|ttf|eot|ico|png|jpe?g|gif|webp|avif|svg|mp4|pdf)$#i', $request->path());
    }

    protected function track(Request $request): void
    {
        $agent = new \Jenssegers\Agent\Agent();
        $agent->setUserAgent($request->userAgent());

        if ($agent->isRobot()) {
            return;
        }

        $browser = $agent->browser();
        $key = [
            'ip_address' => $request->ip(),
            'browser'    => $browser,
            'os'         => $agent->platform(),
            'version'    => $agent->version($browser),
        ];

        $visitor = StatisticsVisitor::where($key)->first();
        $isNew   = false;

        if (!$visitor) {
            try {
                StatisticsVisitor::create($key + ['total_visit' => 1, 'last_visit_at' => now()]);
                $isNew = true;
            } catch (QueryException $e) {
                // 23000: request khác vừa tạo cùng khách này
                if ($e->getCode() != 23000) {
                    throw $e;
                }
                StatisticsVisitor::where($key)->increment('total_visit');
            }
        } else {
            $lastVisit = Carbon::parse($visitor->last_visit_at);
            $visitor->increment('total_visit', 1, ['last_visit_at' => now()]);

            // Xem tiếp trong vòng 10 phút vẫn là một lượt truy cập
            if ($lastVisit->diffInMinutes(now()) < 10) {
                return;
            }
        }

        $visit = StatisticsVisit::firstOrCreate(
            ['date' => now()->toDateString()],
            ['guest' => 0, 'visit' => 0]
        );
        $visit->increment('visit', 1, $isNew ? ['guest' => DB::raw('guest + 1')] : []);
    }
}
