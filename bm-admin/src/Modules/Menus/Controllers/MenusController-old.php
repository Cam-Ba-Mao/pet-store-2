<?php
namespace BmAdmin\Modules\Menus\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use \Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use BmAdmin\Modules\Menus\Models\MenuModel;
use BmAdmin\Modules\Page\Models\PageModel;
use BmAdmin\Modules\Post\Models\PostModel;
use BmAdmin\Modules\Post\Models\PostCategoryModel;

class MenusController extends BaseController
{
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'location', 'lang', 'action', 'orderby'])) {
            return $redirect;
        }

        $location = $request->input('location', 'header');
        $lang = $request->input('lang', 'vi');
        
        if ($lang === 'all') {
            $lang = 'vi';
        }

        $query = MenuModel::where('location', $location)
                      ->where('lang', $lang);

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where('title', 'like', '%' . $keyword . '%');
        }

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
        $perPage = 20;
        $currentItems = array_slice($flatPages, ($currentPage - 1) * $perPage, $perPage);
        $paginatedItems = new LengthAwarePaginator($currentItems, count($flatPages), $perPage);
        $paginatedItems->withPath(url()->current());

        \BmAdmin\Modules\Menus\Classes\MenuTableHook::init();

        return view('menus::index', [
            'data' => $paginatedItems,
        ]);
    }

    public function duplicate($id)
    {
        $menu = MenuModel::findOrFail($id);

        // Tiến hành nhân bản bản ghi (clone dữ liệu)
        $newMenu = $menu->replicate();
        $newMenu->title = $menu->title . ' (Copy)';
        
        // Tăng hoặc tính toán lại thứ tự hiển thị nếu cần
        $newMenu->menu_order = $menu->menu_order + 1;
        $newMenu->save();

        return redirect(admin_url(TAXONOMY) . '?' . http_build_query([
            'location' => $newMenu->location ?? 'header',
            'lang'     => $newMenu->lang ?? 'vi'
        ]))->with('success', 'Nhân bản menu thành công!');
    }

    public function create(Request $request)
    {
        // ✅ Lấy ngôn ngữ từ query hoặc mặc định là 'vi'
        $lang = $request->get('lang', 'vi');
        
        // ✅ BỔ SUNG: Lấy thêm vị trí location từ query (để view create có thể dùng)
        $location = $request->get('location', 'header');

        // Lấy tất cả menu thuộc ngôn ngữ hiện tại, sắp xếp theo thứ tự
        $allMenus = MenuModel::where('lang', $lang)
            ->orderBy('menu_order', 'asc')
            ->get();

        // Sử dụng hàm có sẵn của BaseController để xây dựng danh sách phẳng có phân cấp (level)
        $parents = $this->buildFlatList($allMenus, 'menu_order', 'asc');

        // 1. Lấy dữ liệu mặc định (Lúc này chưa lọc ngôn ngữ, đề phòng trường hợp không có Plugin Lang)
        $pages = PageModel::select('id', 'title')->orderBy('title', 'asc')->get();
        $posts = PostModel::select('id', 'title')->orderBy('title', 'asc')->get();
        $categories = PostCategoryModel::select('id', 'title')->orderBy('title', 'asc')->get();

        // 2. 🟢 DÙNG HOOK: Cho phép các plugin (như Plugin Lang) nhảy vào filter lại dữ liệu theo ngôn ngữ
        // Biến truyền vào bộ lọc bao gồm: Dữ liệu gốc và Ngôn ngữ cần lọc ($lang hoặc $menu->lang)
        $pages      = apply_filters('menu_filter_pages_by_lang', $pages, $lang);
        $posts      = apply_filters('menu_filter_posts_by_lang', $posts, $lang);
        $categories = apply_filters('menu_filter_categories_by_lang', $categories, $lang);
        $folderUpload = get_folder_upload();
            
        // ✅ BỔ SUNG: compact thêm biến 'location' truyền xuống giao diện
        return view('menus::create', compact('parents', 'folderUpload', 'lang', 'location', 'pages', 'posts', 'categories'));
    }

    public function store(Request $request)
    {
        // 🟢 Nếu không có request lang (do tắt plugin), tự động gán mặc định là 'vi' trước khi validate
        if (!$request->filled('lang')) {
            $request->merge(['lang' => 'vi']);
        }
        
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title'      => 'required|string|max:255',
            'slug'       => 'nullable|string|max:255', // Đây chính là URL tùy chỉnh nếu type = custom
            'icon'       => 'nullable',
            'parent_id'  => 'nullable|exists:bm_menus,id',
            'location'   => 'nullable',
            'lang'       => 'required|string|max:10',
            'type'       => 'required|in:custom,page,post,category', 
        ]);

        $validated = $request->validate($rules);
        
        if ($request->input('parent_id') === '') {
            $validated['parent_id'] = null;
        }

        // Thay đổi logic: Nếu KHÔNG PHẢI custom link thì ép thẳng slug thành '#'
        if ($validated['type'] !== 'custom') {
            $slug = '#';
        } else {
            // Nếu là custom link, giữ nguyên chuỗi nhập (hoặc mặc định là '#' nếu để trống)
            $slug = $request->slug ?: '#'; 
        }

        if ($request->parent_id) {
            $parent = MenuModel::find($request->parent_id);
            if ($parent && $parent->lang !== $request->lang) {
                return back()->withErrors(['parent_id' => 'Menu cha phải cùng ngôn ngữ.'])->withInput();
            }
        }

        $objectId = null;
        if ($validated['type'] === 'page') {
            $objectId = $request->input('object_id_page');
        } elseif ($validated['type'] === 'post') {
            $objectId = $request->input('object_id_post');
        } elseif ($validated['type'] === 'category') {
            $objectId = $request->input('object_id_category');
        }

        // Tự tính menu_order lớn nhất hiện tại + 1 (hoặc gán mặc định bằng 0)
        $maxOrder = MenuModel::where('location', $validated['location'] ?? 'header')
                            ->where('lang', $validated['lang'])
                            ->max('menu_order');
        $defaultOrder = is_numeric($maxOrder) ? $maxOrder + 1 : 0;

        $menu = MenuModel::create([
            'title'      => $validated['title'],
            'slug'       => $slug,
            'icon'       => $validated['icon'] ?? null,
            'menu_order' => $defaultOrder, // Tự động gán thứ tự
            'parent_id'  => $validated['parent_id'],
            'active'     => 1, // Mặc định hiển thị khi tạo mới, ra trang index có thể bật/tắt lại sau
            'location'   => $validated['location'] ?? 'header', 
            'lang'       => $validated['lang'],
            'type'       => $validated['type'], 
            'object_id'  => $objectId,
        ]);

        return redirect(admin_url(TAXONOMY) . '?' . http_build_query([
            'location' => $menu->location,
            'lang'     => $menu->lang
        ]))->with('success', 'Thêm menu thành công!');
    }

    public function edit($id)
    {
        $menu = MenuModel::findOrFail($id);

        // Lấy toàn bộ menu trừ chính nó (để tránh menu tự chọn chính nó làm cha)
        $allMenus = MenuModel::where('id', '!=', $id)
            ->where('lang', $menu->lang)
            ->orderBy('menu_order', 'asc')
            ->get();

        // Sử dụng hàm có sẵn của BaseController để xây dựng danh sách phẳng có phân cấp (level)
        $parents = $this->buildFlatList($allMenus, 'menu_order', 'asc');

        // 1. Lấy dữ liệu mặc định (Lúc này chưa lọc ngôn ngữ, đề phòng trường hợp không có Plugin Lang)
        $pages = PageModel::select('id', 'title')->orderBy('title', 'asc')->get();
        $posts = PostModel::select('id', 'title')->orderBy('title', 'asc')->get();
        $categories = PostCategoryModel::select('id', 'title')->orderBy('title', 'asc')->get();

        $currentLang = $menu->lang ?? 'vi';

        // 2. 🟢 DÙNG HOOK: Cho phép các plugin (như Plugin Lang) nhảy vào filter lại dữ liệu theo ngôn ngữ
        // Biến truyền vào bộ lọc bao gồm: Dữ liệu gốc và Ngôn ngữ cần lọc ($lang hoặc $menu->lang)
        $pages      = apply_filters('menu_filter_pages_by_lang', $pages, $currentLang);
        $posts      = apply_filters('menu_filter_posts_by_lang', $posts, $currentLang);
        $categories = apply_filters('menu_filter_categories_by_lang', $categories, $currentLang);

        $folderUpload = get_folder_upload();
        return view('menus::edit', compact('menu', 'parents', 'folderUpload', 'pages', 'posts', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $menu = MenuModel::findOrFail($id);

        // 🟢 Nếu không có request lang (do tắt plugin), giữ nguyên ngôn ngữ cũ của menu hoặc gán 'vi'
        if (!$request->filled('lang')) {
            $request->merge(['lang' => $menu->lang ?? 'vi']);
        }

        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title'      => 'required|string|max:255',
            'slug'       => 'nullable|string|max:255',
            'icon'       => 'nullable',
            'parent_id'  => 'nullable|exists:bm_menus,id',
            'location'   => 'nullable',
            'lang'       => 'required|string|max:10',
            'type'       => 'required|in:custom,page,post,category', 
        ]);

        $validated = $request->validate($rules);

        // Thay đổi logic: Nếu KHÔNG PHẢI custom link thì ép thẳng slug thành '#'
        if ($validated['type'] !== 'custom') {
            $slug = '#';
        } else {
            // Nếu là custom link, giữ nguyên chuỗi nhập (hoặc mặc định là '#' nếu để trống)
            $slug = $request->slug ?: '#'; 
        }
        
        if ($request->input('parent_id') === '') {
            $validated['parent_id'] = null;
        }

        $objectId = null;
        if ($validated['type'] === 'page') {
            $objectId = $request->input('object_id_page');
        } elseif ($validated['type'] === 'post') {
            $objectId = $request->input('object_id_post');
        } elseif ($validated['type'] === 'category') {
            $objectId = $request->input('object_id_category');
        }

        if ($request->parent_id) {
            $parentLang = MenuModel::find($request->parent_id)->lang ?? null;
            if ($parentLang !== $request->lang) {
                return back()->withErrors(['parent_id' => 'Menu cha phải cùng ngôn ngữ.']);
            }
        }
        
        $menu->update([
            'title'      => $validated['title'],
            'slug'       => $slug,
            'icon'       => $validated['icon'],
            'menu_order' => $menu->menu_order,
            'parent_id'  => $validated['parent_id'],
            'active'     => $menu->active,
            'location'   => $validated['location'],
            'lang'       => $validated['lang'],
            'type'       => $validated['type'],
            'object_id'  => $objectId,
        ]);

        return redirect(admin_url(TAXONOMY) . '?' . http_build_query([
            'location' => $menu->location ?? 'header',
            'lang'     => $menu->lang ?? 'vi'
        ]))->with('success', 'Cập nhật menu thành công!');
    }

    public function delete($id)
    {    
        $menu = MenuModel::findOrFail($id);
        // Gán lại parent_id cho các con
        MenuModel::where('parent_id', $id)->update(['parent_id' => null]);
        $menu->delete();
        return redirect(admin_url(TAXONOMY))->with('success', 'Xóa menu thành công!');
    }

    protected function bulkAction($request=null)
    {
        // 🔴 PHẦN XỬ LÝ ĐÃ SỬA: Giữ lại bộ lọc Lang và Location sau khi chạy Action hàng loạt
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            // ✅ Tự lấy lại dữ liệu từ request, nếu trống thì dùng mặc định giống index()
            $location = $request->input('location', 'header');
            $lang = $request->input('lang', 'vi');
            
            // Tạo chuỗi query quy định quay về đúng Ngôn ngữ và Vị trí cũ
            $redirectUrl = admin_url(TAXONOMY) . '?' . http_build_query([
                'location' => $location,
                'lang'     => $lang
            ]);

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'update':
                            $orders = $request->orders[$id] ?? 0;
                            MenuModel::where('id', $id)->update(['menu_order' => $orders]);
                            $notification = 'Đã cập nhật menu thành công';
                            break;
                        case 'display':
                            MenuModel::where('id', $id)->update(['active' => 1]);
                            $notification = 'Đã hiển thị menu thành công';
                            break;
                        case 'hidden':
                            MenuModel::where('id', $id)->update(['active' => 0]);
                            $notification = 'Đã ẩn menu thành công';
                            break;
                        case 'delete':
                            $menu = MenuModel::where('id', $id);
                            MenuModel::where('parent_id', $id)->update(['parent_id' => null]);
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
    