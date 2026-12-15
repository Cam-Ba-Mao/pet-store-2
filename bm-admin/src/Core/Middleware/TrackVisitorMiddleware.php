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
use Illuminate\Support\Facades\Schema;

class TrackVisitorMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $ip = $request->ip();
            $userAgent = $request->userAgent();

            $agent = new \Jenssegers\Agent\Agent();
            $agent->setUserAgent($userAgent);

            // 1. Bỏ qua bot
            if ($agent->isRobot()) {
                return $next($request);
            }

            // Kiểm tra nếu KHÔNG có bảng thì bỏ qua:
            if (!Schema::hasTable('bm_statistics_visitor') && !Schema::hasTable('bm_statistics_visit')) {
                return $next($request);
            }

            $browser = $agent->browser();
            $version = $agent->version($browser);
            $os = $agent->platform();

            // 2. Thống kê hôm nay (Khởi tạo 1 lần duy nhất)
            $today = now()->toDateString();
            $visit = StatisticsVisit::firstOrCreate(
                ['date' => $today],
                ['guest' => 0, 'visit' => 0]
            );

            // 3. Kiểm tra và cập nhật visitor an toàn
            try {
                $visitor = StatisticsVisitor::where([
                    'ip_address' => $ip,
                    'browser'    => $browser,
                    'os'         => $os,
                    'version'    => $version,
                ])->first();

                if ($visitor) {
                    $lastVisit = Carbon::parse($visitor->last_visit_at);
                    
                    // Cập nhật lại thời gian truy cập gần nhất
                    $visitor->update([
                        'total_visit'   => $visitor->total_visit + 1,
                        'last_visit_at' => now(),
                    ]);

                    // Nếu trong vòng 10 phút thì bỏ qua, không tính pageview tiếp theo
                    if ($lastVisit->diffInMinutes(now()) < 10) {
                        return $next($request);
                    }
                } else {
                    // Tạo mới an toàn, nếu trùng do xung đột đồng thời sẽ nhảy vào catch
                    StatisticsVisitor::create([
                        'ip_address'    => $ip,
                        'browser'       => $browser,
                        'os'            => $os,
                        'version'       => $version,
                        'total_visit'   => 1,
                        'last_visit_at' => now(),
                    ]);

                    $visit->increment('guest');
                }
            } catch (\Illuminate\Database\QueryException $e) {
                // Bắt lỗi trùng khóa duy nhất (Duplicate entry code 23000) do request đồng thời
                if ($e->getCode() == 23000) {
                    StatisticsVisitor::where([
                        'ip_address' => $ip,
                        'browser'    => $browser,
                        'os'         => $os,
                        'version'    => $version,
                    ])->increment('total_visit');
                } else {
                    throw $e;
                }
            }

            // 4. Ghi tổng truy cập trang trong ngày
            $visit->increment('visit');

        } catch (\Throwable $e) {
            // Bắt trọn mọi ngoại lệ kết nối/DB chớp nhoáng khi bấm liên tục để tránh crash trang
        }

        return $next($request);
    }
}