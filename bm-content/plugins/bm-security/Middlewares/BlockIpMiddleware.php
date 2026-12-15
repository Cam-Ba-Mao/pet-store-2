<?php
namespace BmContent\Plugins\BmSecurity\Middlewares;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;
use BmContent\Plugins\BmSecurity\Models\BlockedIpModel;
use BmContent\Plugins\BmSecurity\Models\SecurityLogModel;

class BlockIpMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();

        // 1. Kiểm tra IP trong bảng cấm
        $blockedRecord = BlockedIpModel::where('ip_address', $ip)->first();

        if ($blockedRecord) {
            // Trường hợp 1: Vẫn đang trong thời gian bị cấm (blocked_until null = vĩnh viễn, hoặc > hiện tại)
            if (is_null($blockedRecord->blocked_until) || $blockedRecord->blocked_until->isFuture()) {
                $blockedUntil = $blockedRecord->blocked_until 
                    ? $blockedRecord->blocked_until->format('H:i d/m/Y') 
                    : 'Vĩnh viễn';

                return response()->view('bm-security::blocked', [
                    'ip'           => $ip,
                    'blockedUntil' => $blockedUntil
                ], 403);
            }

            // Trường hợp 2: Đã HẾT HẠN khóa -> Tự động xóa bản ghi rác này đi
            $blockedRecord->delete();
        }

        // 2. Logic quét file nhạy cảm
        $rawPatterns = get_option('bm_security_sensitive_patterns', ".env\n.git\n.htaccess\nwp-config.php\nxmlrpc.php\nphpinfo.php\ncomposer.json");
        $patterns    = array_filter(array_map('trim', explode("\n", $rawPatterns)));
        $blockHours  = (int) get_option('bm_security_scan_block_hours', 24);

        $uri = $request->getRequestUri();
        foreach ($patterns as $pattern) {
            if (!empty($pattern) && preg_match('/' . preg_quote($pattern, '/') . '/i', $uri)) {
                
                SecurityLogModel::create([
                    'event_type' => 'sensitive_file_scan',
                    'url'        => $request->fullUrl(),
                    'ip_address' => $ip,
                    'user_agent' => substr($request->header('User-Agent', ''), 0, 500),
                    'details'    => 'Phát hiện cố tình truy cập/quét file nhạy cảm: ' . $uri,
                ]);

                $blockedUntilTime = now()->addHours($blockHours);

                BlockedIpModel::updateOrCreate(
                    ['ip_address' => $ip],
                    [
                        'reason'        => 'Tự động cấm: Dò quét file nhạy cảm (' . $uri . ')',
                        'blocked_until' => $blockedUntilTime,
                    ]
                );

                return response()->view('bm-security::blocked', [
                    'ip'           => $ip,
                    'blockedUntil' => $blockedUntilTime->format('H:i d/m/Y')
                ], 403);
            }
        }

        return $next($request);
    }
}