<?php
namespace BmAdmin\Modules\User\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Core\Services\BmAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use BmAdmin\Modules\User\Models\BmRole;

class UserPermissionController extends BaseController
{
    public function index(Request $request)
    {
        $role = $request->input('role');

        $roles = BmRole::select('role_key', 'role_name')->get();
        $currentRole = $roles->firstWhere('role_key', $role);
        $roleName = $currentRole ? $currentRole->role_name : $role;

        if (!$role && count($roles)) {
            $role = $roles[0]->role_key;
        }

        // Danh sách module
        $modules = [
            'post', 'post_category', 'post_tag', 'page', 'comment', 'product',
            'product_category', 'product_attributes', 'product_attribute_value',
            'coupon', 'payment-method', 'order', 'media', 'theme', 'menu', 'plugin',
            'seo', 'sitemap', 'redirect', 'email-template', 'user', 'options'
        ];

        $modules = apply_filters('bm_admin_modules_list', $modules);

        // Action mặc định riêng cho từng module
        $moduleDefaultActions = [
            'post' => ['index', 'create', 'edit', 'delete'],
            'post_category' => ['index', 'create', 'edit', 'delete'],
            'post_tag' => ['index', 'create', 'edit', 'delete'],
            'page' => ['index', 'create', 'edit', 'delete'],
            'comment' => ['index', 'create', 'edit', 'delete'],
            'product' => ['index', 'create', 'edit', 'delete'],
            'product_category' => ['index', 'create', 'edit', 'delete'],
            'product_attributes' => ['index', 'create', 'edit', 'delete'],
            'product_attribute_value' => ['index', 'create', 'edit', 'delete'],
            'coupon' => ['index', 'create', 'edit', 'delete'],
            'payment-method' => ['index', 'create', 'edit', 'delete'],
            'order' => ['index', 'create', 'edit', 'delete'],
            'media' => ['index', 'create', 'edit', 'delete'],
            'theme' => ['index', 'create', 'edit', 'delete'],
            'menu' => ['index', 'create', 'edit', 'delete'],
            'plugin' => ['index'],          // plugin chỉ có index
            'seo' => ['index', 'create', 'edit', 'delete'],
            'sitemap' => ['index', 'create', 'edit', 'delete'],
            'redirect' => ['index', 'create', 'edit', 'delete'],
            'email-template' => ['index', 'create', 'edit', 'delete'],
            'user' => ['index', 'create', 'edit', 'delete'],
            'options' => ['index']          // options chỉ có index
        ];

        $moduleDefaultActions = apply_filters('bm_admin_modules_default_actions', $moduleDefaultActions);

        // Action đặc biệt của từng module
        $moduleSpecialActions = [
            'options' => ['reading', 'post', 'comment', 'smtp'],
            'post' => ['publish', 'edit_others'],
            'page' => ['publish', 'edit_others'],
        ];

        // Tạo danh sách action hoàn chỉnh cho từng module
        $moduleActions = [];
        foreach ($modules as $m) {
            $moduleActions[$m] = $moduleDefaultActions[$m] ?? ['index', 'create', 'edit', 'delete'];

            if (isset($moduleSpecialActions[$m])) {
                $moduleActions[$m] = array_merge($moduleActions[$m], $moduleSpecialActions[$m]);
            }
        }

        // Tạo danh sách action tổng hợp (để render header bảng)
        $allActions = array_unique(array_merge(...array_values($moduleActions)));

        // Load permissions từ DB
        $permissions = DB::table('bm_permissions')
            ->where('role_key', $role)
            ->get()
            ->groupBy('module')
            ->map(function ($items) {
                return $items->pluck('allowed', 'action')->toArray();
            })->toArray();

        return view('user::permission.index', compact(
            'roles',
            'role',
            'roleName',
            'modules',
            'moduleActions',
            'allActions',
            'permissions'
        ));
    }

    public function updatePermission(Request $request)
    {
        $request->validate([
            'role' => 'required|string|exists:bm_roles,role_key',
            'permissions' => 'nullable|array',
            'permissions.*' => 'array',
        ]);
        $role = $request->input('role');

        DB::table('bm_permissions')->where('role_key', $role)->delete();

        $data = [];
        foreach ($request->permissions ?? [] as $module => $actions) {
            foreach ($actions as $action => $value) {
                $data[] = [
                    'role_key' => $role,
                    'module' => $module,
                    'action' => $action,
                    'allowed' => 1
                ];
            }
        }

        if (!empty($data)) {
            DB::table('bm_permissions')->insert($data);
        }
        BmAuth::expireCookieRFM();

        return redirect()->back()->with('success', 'Cập nhật phân quyền thành công!');
    }
}
