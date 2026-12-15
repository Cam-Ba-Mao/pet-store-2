<?php
namespace BmAdmin\Modules\Sidebar\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use BmAdmin\Modules\Sidebar\Models\SidebarModel;

class SidebarController extends BaseController
{
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'orders', 'order', 'orderby', 'action'])) {
            return $redirect;
        }

        $query = SidebarModel::latest();

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $orderby = $request->input('orderby');
            $order = $request->input('order');
            $query->orderBy($orderby, $order);
        } else {
            $orderby = 'menu_order';
            $order = 'asc';
            $query->orderBy('menu_order', 'asc'); // Mặc định: lấy theo thứ tự order
        }

        $menus = $query->get();

        // Xây flat list có indent level
        $flatPages = $this->buildFlatList($menus, $orderby, $order);
        
        // Phân trang
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 50;
        $currentItems = array_slice($flatPages, ($currentPage - 1) * $perPage, $perPage);
        $paginatedItems = new LengthAwarePaginator($currentItems, count($flatPages), $perPage);
        $paginatedItems->withPath(url()->current());

        \BmAdmin\Modules\Sidebar\Classes\SidebarTableHook::init();
        
        return view('sidebar::index', [
            'data' => $paginatedItems,
        ]);
    }

    public function create()
    {
        // Lấy toàn bộ menu sắp xếp theo thứ tự
        $allMenus = SidebarModel::orderBy('menu_order', 'asc')->get();

        // Xây dựng danh sách phẳng có phân cấp (level) giống bên edit()
        $parents = $this->buildFlatList($allMenus, 'menu_order', 'asc');

        return view('sidebar::create', compact('parents'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required',
            'title_en' => 'nullable',
            'route' => 'required',
            'icon' => 'nullable',
            'menu_order' => 'required|integer',
            'parent_id' => 'nullable|exists:bm_sidebars,id',
            'active' => 'boolean',
        ]);

        // Sửa tại đây: nếu là chuỗi rỗng, ép về null
        if (empty($data['parent_id'])) {
            $data['parent_id'] = null;
        }
        $data['active'] = $request->active ?? 0;

        SidebarModel::create($data);
        return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Thêm menu thành công!');
    }

    public function edit($id)
    {
        $sidebar = SidebarModel::findOrFail($id);
        // Lấy toàn bộ menu trừ chính nó (để tránh menu tự chọn chính nó làm cha)
        $allMenus = SidebarModel::where('id', '!=', $id)
            ->orderBy('menu_order', 'asc')
            ->get();

        // Sử dụng hàm có sẵn của BaseController để xây dựng danh sách phẳng có phân cấp (level)
        $parents = $this->buildFlatList($allMenus, 'menu_order', 'asc');

        return view('sidebar::edit', compact('sidebar', 'parents'));
    }

    public function update(Request $request, $id)
    {
        $sidebar = SidebarModel::findOrFail($id);

        // Bỏ apply_filters hoặc chỉ định rõ các trường thực tế có trong form
        $validated = $request->validate([
            'title'      => 'required',
            'title_en'   => 'nullable',
            'route'      => 'required',
            'icon'       => 'nullable',
            'menu_order' => 'required|integer',
            'parent_id'  => 'nullable',
            'active'     => 'nullable',
        ]);

        $slug = $request->route ? str_slug($request->route) : str_slug($request->title);

        $parentId = $request->input('parent_id');
        if (empty($parentId)) {
            $parentId = null;
        }

        $sidebar->update([
            'title'      => $request->input('title'),
            'title_en'   => $request->input('title_en'),
            'route'      => $slug,
            'icon'       => $request->input('icon'),
            'menu_order' => $request->input('menu_order', 0),
            'parent_id'  => $parentId,
            'active'     => $request->has('active') ? 1 : 0,
        ]);

        return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Cập nhật menu thành công!');
    }

    public function delete($id)
    {    
        $menu = SidebarModel::findOrFail($id);
        // Gán lại parent_id cho các con
        SidebarModel::where('parent_id', $id)->update(['parent_id' => null]);
        $menu->delete();
        return redirect(admin_url(TAXONOMY))->with('success', 'Xóa menu thành công!');
    }

    protected function bulkAction($request=null)
    {
        // 🔴 PHẦN XỬ LÝ ĐÃ SỬA: Giữ lại bộ lọc Lang và Location sau khi chạy Action hàng loạt
        if ($request->filled('action')) {
            $redirectUrl = admin_url(TAXONOMY, 'index');
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'update':
                            $orders = $request->orders[$id] ?? 0;
                            SidebarModel::where('id', $id)->update(['menu_order' => $orders]);
                            $notification = 'Đã cập nhật menu thành công';
                            break;
                        case 'display':
                            SidebarModel::where('id', $id)->update(['active' => 1]);
                            $notification = 'Đã hiển thị menu thành công';
                            break;
                        case 'hidden':
                            SidebarModel::where('id', $id)->update(['active' => 0]);
                            $notification = 'Đã ẩn menu thành công';
                            break;
                        case 'delete':
                            $menu = SidebarModel::where('id', $id);
                            SidebarModel::where('parent_id', $id)->update(['parent_id' => null]);
                            $menu->delete();
                            $notification = 'Đã xóa menu thành công';
                            break;
                        default:
                            return redirect($redirectUrl)->with('error', 'Hành động không hợp lệ');
                    }
                }
                return redirect($redirectUrl)->with('success', $notification);
            } else {
                return redirect($redirectUrl)->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }
    }
}
    