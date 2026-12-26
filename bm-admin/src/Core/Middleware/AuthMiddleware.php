<?php
namespace BmAdmin\Core\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use BmAdmin\Modules\User\Models\BmUser;
use BmAdmin\Modules\User\Models\BmRole;
use BmAdmin\Core\Services\BmAuth;

class AuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // ===== 1. Chặn bot theo User-Agent =====
        $userAgent = strtolower($request->userAgent());
        $blockedBots = [
            'googlebot', 'bingbot', 'slurp', 'duckduckbot', 'baiduspider',
            'yandexbot', 'sogou', 'exabot', 'facebot', 'ia_archiver',
            'chatgpt', 'gptbot', 'anthropic-ai', 'facebookexternalhit'
        ];

        foreach ($blockedBots as $bot) {
            if (strpos($userAgent, $bot) !== false) {
                abort(403, 'Access denied for bots.');
            }
        }

        // ===== 2. Kiểm tra đăng nhập =====
        if (!BmAuth::check()) {
            return redirect(url('bm-login'));
        }

        $user = BmAuth::user();

        // Nếu không tìm thấy user hoặc tài khoản bị khoá
        if (!$user || $user->user_status === 'suspended') {
            // Xoá session
            BmAuth::logout();

            return redirect(url('bm-login'))->with('error', 'Tài khoản của bạn đã bị khóa.');
        }

        // 🛡️ BẮN RA MỘT ACTION HOOK ĐỂ PLUGIN OTP CAN THIỆP NGẮT LUỒNG
        if (function_exists('do_action')) {
            // Truyền $request và $user qua để plugin có đủ dữ liệu kiểm tra
            do_action('bm_auth_middleware_extra_check', $request, $user);
        }

        // Cập nhật lại quyền trong session
        $userRole = $user->role->role_key ?? $user->role_key; 

        // Cập nhật lại quyền trong session
        session()->put('user_role', $userRole);

        // Danh sách quyền được phép truy cập
        // Lấy các vai trò không phải subscriber
        static $allowedRoles = null;
        if ($allowedRoles === null) {
            $allowedRoles = BmRole::where('role_key', '!=', 'subscriber')
                ->pluck('role_key')->toArray();
        }

        // Kiểm tra quyền
        if (!in_array($userRole, $allowedRoles)) {
            return redirect('/')->with('error', 'Bạn không có quyền truy cập trang này.');
        }

        // Cookie để FileManager biết ai đang đăng nhập
        BmAuth::refreshCookieUserRFM($user);

        // ===== 3. Lấy response sau khi request được xử lý =====
        $response = $next($request);

        // ===== 4. Thêm header chặn index cho bot tuân thủ chuẩn =====
        if ($request->is('bm-admin/*') || $request->is('bm-login*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow', true);
        }

        return $response;
    }
}
