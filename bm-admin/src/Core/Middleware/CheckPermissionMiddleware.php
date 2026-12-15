<?php
namespace BmAdmin\Core\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CheckPermissionMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Các action được kiểm tra quyền
        $actions = ['index', 'create', 'edit', 'delete'];

        // Các action cần ghi log
        $loggableActions = ['store', 'update', 'delete'];

        $module = defined('TAXONOMY') ? TAXONOMY : ($request->segment(2) ?? 'dashboard');
        $action = defined('TYPENOW') ? TYPENOW : ($request->segment(3) ?? 'index');

        // Mặc định không có ID
        $name_id = null;

        // Lấy ID từ Constant đã định nghĩa ở ServiceProvider, 
        // nếu không có thì mới tìm ở request input (cho trường hợp submit form)
        $name_id = (defined('PAGE_ID') && PAGE_ID) ? PAGE_ID : $request->input('id');

        // Với các action quan trọng, nếu vẫn chưa có ID, thử tìm lại lần cuối trong input
        if (in_array($action, ['edit', 'delete', 'update']) && !$name_id) {
            $name_id = $request->input('id');
        }

        // Không kiểm tra gì nếu là administrator hoặc module là dashboard, otp
        $excludedModules = ['dashboard', 'otp', 'profile'];
        if (session('user_role') === 'administrator' || in_array($module, $excludedModules)) {
            // Ghi log nếu là action quan trọng
            if (in_array($action, $loggableActions)) {
                log_admin_action($action, $name_id);;
            }
            return $next($request);
        }

        // Chỉ kiểm tra quyền nếu action nằm trong danh sách
        if (in_array($action, $actions)) {
            if (!$this->userCan($module, $action)) {
                abort(403, 'Bạn không có quyền truy cập chức năng này.');
            }

            // ✅ Ghi log admin nếu có quyền và là action liên quan
            if (in_array($action, $loggableActions)) {
                log_admin_action($action, $name_id);;
            }
        }

        return $next($request);
    }

    public function userCan($module, $action, $role = null): bool
    {
        $role = $role ?? session('user_role');
        if (!$role) return false;

        $key = "{$role}_{$module}_{$action}";

        static $cache = [];
        if (isset($cache[$key])) return $cache[$key];

        $allowed = DB::table('bm_permissions')
            ->where('role_key', $role)
            ->where('module', $module)
            ->where('action', $action)
            ->value('allowed');

        return $cache[$key] = ($allowed == 1);
    }
}
