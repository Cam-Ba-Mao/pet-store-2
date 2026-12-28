<?php
namespace BmAdmin\Modules\User\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Core\Services\BmAuth;
use BmAdmin\Modules\User\Models\BmRole;
use Illuminate\Http\Request;
use Carbon\Carbon;

class UserRoleController extends BaseController
{    
    public function index(Request $request)
    {
        $query = BmRole::query();

        // Tìm kiếm
        if ($request->has('search') && $request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where('role_name', 'like', '%' . $keyword . '%');
        }

        // Hành động hàng loạt
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    $role = BmRole::where('id', $id)->first();

                    if (!$role) continue;

                    if ($role->isProtected()) {
                        return redirect(admin_url(TAXONOMY))->with('error', 'Không thể xóa vai trò mặc định.');
                    }

                    switch ($action) {
                        case 'delete':
                            BmRole::where('id', $id)->delete();
                            BmAuth::expireCookieRFM();
                            $notification = 'Xóa vai trò thành công.';
                            break;
                        default:
                            return redirect(admin_url(TAXONOMY))->with('error', 'Hành động không hợp lệ.');
                    }
                }
                return redirect(admin_url(TAXONOMY))->with('success', $notification);
            } else {
                return redirect(admin_url(TAXONOMY))->with('error', 'Vui lòng chọn ít nhất một mục để thao tác.');
            }
        }

        $roles = $query->paginate(20)->withQueryString();

        \BmAdmin\Modules\User\Classes\UserRoleTableHook::init(); // Khởi tạo các hook cho bảng vai trò người dùng

        return view('user::role.index', [
            'data' => $roles,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'role_name' => 'required|string|max:100',
            'role_key' => 'required|string|max:50|unique:bm_roles,role_key',
        ]);

        BmRole::create([
            'role_name' => $request->role_name,
            'role_key' => $request->role_key,
        ]);

        return redirect()->back()->with('success', 'Thêm vai trò thành công.');
    }

    public function edit($id)
    {
        $role = BmRole::where('id', $id)->firstOrFail();

        return view('user::role.edit', compact('role'));
    }

    // HTTP PUT/PATCH Xử lý lưu dữ liệu cập nhật bản ghi
    public function update(Request $request, $id)
    {
        $request->validate([
            'role_name' => 'required|string|max:100',
        ]);

        $role = BmRole::where('id', $id)->firstOrFail();

        $role->update([
            'role_name' => $request->role_name,
        ]);

        return redirect(admin_url(TAXONOMY))->with('success', 'Vai trò đã được cập nhật.');
    }

    public function delete($id)
    {
        $role = BmRole::where('id', $id)->firstOrFail();

        if ($role->isProtected()) {
            return back()->with('error', 'Không thể xóa vai trò mặc định.');
        }

        $role->delete();
        BmAuth::expireCookieRFM();
        return back()->with('success', 'Xóa vai trò thành công.');
    }
}
