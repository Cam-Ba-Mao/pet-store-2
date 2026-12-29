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

/**
 * Kiểm tra quyền cho mọi trang quản trị. Thao tác lạ luôn cần quyền sửa, không có thao tác nào được đi qua tự do.
 */
class CheckPermissionMiddleware
{
    /** Thao tác trên đường dẫn (chữ thường) => quyền cần có */
    const ABILITIES = [
        'index'       => 'index',
        'usage'       => 'index',
        'preview'     => 'index',
        'create'      => 'create',
        'store'       => 'create',
        'edit'        => 'edit',
        'update'      => 'edit',
        'delete'      => 'delete',
        'destroy'     => 'delete',
        'empty_trash' => 'delete',
    ];

    /** Hành động (?do=..., ?action=...) cần quyền xóa. Hành động khác cần quyền sửa */
    const DELETE_TASKS = ['delete', 'destroy', 'trash', 'empty_trash'];

    /** Thao tác thay đổi dữ liệu mà giao diện đang gọi bằng liên kết GET */
    const GET_WRITES = [
        'action', 'store', 'update', 'delete', 'destroy', 'empty_trash', 'suspend', 'active', 'save', 'sync',
        'updatepermission', 'updateschedule', 'sendtest', 'cancelpendingemail',
        'destroysessions', 'destroysinglesession', 'destroyothersessions',
    ];

    const LOGGED = ['store', 'update', 'delete'];

    public function handle(Request $request, Closure $next): Response
    {
        $module = defined('TAXONOMY') ? TAXONOMY : ($request->segment(2) ?? 'dashboard');
        $action = strtolower(defined('TYPENOW') ? TYPENOW : ($request->segment(3) ?? 'index'));
        $action = is_numeric($action) ? 'index' : $action;

        // ID từ Constant đã định nghĩa ở ServiceProvider, nếu không có thì lấy trong form gửi lên
        $name_id = (defined('PAGE_ID') && PAGE_ID) ? PAGE_ID : $request->input('id');

        $tasks = $this->tasks($request, $action);

        if ($this->isForgedGet($request, $action, $tasks)) {
            abort(403, 'Liên kết này không được mở từ trang quản trị. Vui lòng quay lại trang quản trị và thử lại.');
        }

        $excludedModules = ['dashboard', 'otp', 'profile'];
        if (session('user_role') !== 'administrator' && !in_array($module, $excludedModules, true)) {
            if (!$this->allows($module, $action, $tasks)) {
                abort(403, 'Bạn không có quyền thực hiện thao tác này.');
            }
        }

        if (in_array($action, self::LOGGED, true)) {
            log_admin_action($action, $name_id);
        }

        return $next($request);
    }

    /**
     * Hành động đi kèm trang: ?do=trash, /action/trash/5, hoặc hàng loạt trên danh sách: ?action=trash&ids[]=1
     */
    protected function tasks(Request $request, string $action): array
    {
        $tasks = [];

        if ($action === 'action') {
            $tasks = [$request->input('do'), $request->segment(4), $request->segment(5)];
        } elseif ($action === 'index' && $request->filled('ids')) {
            // 'bulk' để thao tác hàng loạt không có tên, ví dụ đổi vai trò, vẫn cần quyền sửa
            $tasks = ['bulk', $request->input('action'), $request->input('doaction'), $request->input('doaction2')];
        }

        $tasks = array_filter($tasks, fn ($task) => is_string($task) && $task !== '' && !is_numeric($task));

        return array_values(array_map('strtolower', $tasks));
    }

    protected function allows(string $module, string $action, array $tasks): bool
    {
        if ($action === 'action' || $tasks) {
            $ability = array_intersect($tasks, self::DELETE_TASKS) ? 'delete' : 'edit';

            return $this->userCan($module, $ability);
        }

        // Thao tác có ô riêng trong bảng phân quyền, ví dụ options/reading
        if ($this->userCan($module, $action)) {
            return true;
        }

        return $this->userCan($module, self::ABILITIES[$action] ?? 'edit');
    }

    /**
     * Laravel chỉ kiểm tra CSRF cho POST. Với liên kết GET có thay đổi dữ liệu, yêu cầu phải được bấm từ chính website này.
     */
    protected function isForgedGet(Request $request, string $action, array $tasks): bool
    {
        if (!in_array($request->method(), ['GET', 'HEAD'], true)) {
            return false;
        }

        if (!$tasks && !in_array($action, self::GET_WRITES, true)) {
            return false;
        }

        if ($site = $request->headers->get('Sec-Fetch-Site')) {
            return $site !== 'same-origin';
        }

        // Trình duyệt không gửi Sec-Fetch-Site khi chạy http thường, nên xét Referer
        $referer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);

        return !$referer || strcasecmp($referer, $request->getHost()) !== 0;
    }

    public function userCan($module, $action, $role = null): bool
    {
        $role = $role ?? session('user_role');
        if (!$role) return false;

        // Quản trị viên có mọi quyền, không cần dòng nào trong bảng phân quyền
        if ($role === 'administrator') return true;

        static $cache = [];
        $key = "{$role}|{$module}|{$action}";
        if (isset($cache[$key])) return $cache[$key];

        $allowed = DB::table('bm_permissions')
            ->where('role_key', $role)
            ->where('module', $module)
            ->where('action', $action)
            ->value('allowed');

        return $cache[$key] = ($allowed == 1);
    }
}
