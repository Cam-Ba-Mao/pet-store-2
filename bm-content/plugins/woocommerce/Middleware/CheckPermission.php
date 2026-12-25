<?php
namespace BmContent\Plugins\Woocommerce\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;

/**
 * Kiểm tra quyền cho các trang admin của WooCommerce theo bảng phân quyền (Thành viên → Phân quyền).
 * CheckPermissionMiddleware của core bỏ qua store, update và hành động hàng loạt nên không đủ dùng ở đây.
 */
class CheckPermission
{
    /** Trang con có quyền riêng. Đường dẫn dài đứng trước */
    const MODULES = [
        'product/attributes/value' => 'product_attribute_value',
        'product/attributes'       => 'product_attributes',
        'product/category'         => 'product_category',
    ];

    /** Thao tác trên đường dẫn => quyền cần có. Thao tác lạ thì cần quyền sửa */
    const ACTIONS = [
        'index'   => 'index',
        'create'  => 'create',
        'store'   => 'create',
        'edit'    => 'edit',
        'update'  => 'edit',
        'delete'  => 'delete',
        'setting' => 'setting',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (session('user_role') !== 'administrator') {
            [$module, $action] = $this->resolve($request);

            abort_unless(user_can($module, $action), 403, 'Bạn không có quyền thực hiện thao tác này.');
        }

        return $next($request);
    }

    /** @return array{0: string, 1: string} [module, quyền] */
    private function resolve(Request $request): array
    {
        $path   = implode('/', array_slice($request->segments(), 1)); // Bỏ "bm-admin"
        $base   = $request->segment(2);
        $module = $base;

        foreach (self::MODULES as $prefix => $name) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                [$base, $module] = [$prefix, $name];
                break;
            }
        }

        $action = explode('/', ltrim(substr($path, strlen($base)), '/'))[0];
        $action = $action === '' || is_numeric($action) ? 'index' : $action;

        // Hành động hàng loạt gửi vào trang danh sách: ?action=delete&ids[]=...
        if ($action === 'index' && $request->filled('action') && $request->input('action') !== 'search') {
            return [$module, in_array($request->input('action'), ['delete', 'trash'], true) ? 'delete' : 'edit'];
        }

        return [$module, self::ACTIONS[$action] ?? 'edit'];
    }
}
