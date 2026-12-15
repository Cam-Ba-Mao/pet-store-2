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
use BmAdmin\Modules\Post\Models\TagModel;

class MenusController extends BaseController
{
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'location', 'lang', 'action', 'orderby', 'menu_items'])) {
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

        $menus = $query->orderBy('menu_order', 'asc')->orderBy('id', 'asc')->get();
        
        $flatPages = $this->buildFlatList($menus, 'menu_order', 'asc');

        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $currentItems = array_slice($flatPages, ($currentPage - 1) * $perPage, $perPage);
        $paginatedItems = new LengthAwarePaginator($currentItems, count($flatPages), $perPage);
        $paginatedItems->withPath(url()->current());

        $pages = PageModel::select('id', 'title')->orderBy('title', 'asc')->get();
        $posts = PostModel::select('id', 'title')->orderBy('title', 'asc')->get();
        $categories = PostCategoryModel::select('id', 'title')->orderBy('title', 'asc')->get();
        $tags = TagModel::select('id', 'title')->orderBy('title', 'asc')->get();

        $pages      = apply_filters('menu_filter_objects_by_lang', $pages, $lang, 'page');
        $posts      = apply_filters('menu_filter_objects_by_lang', $posts, $lang, 'post');
        $categories = apply_filters('menu_filter_objects_by_lang', $categories, $lang, 'post_category');
        $tags       = apply_filters('menu_filter_objects_by_lang', $tags, $lang, 'post_tag');         

        $folderUpload = get_folder_upload();

        \BmAdmin\Modules\Menus\Classes\MenuTableHook::init();

        // Lấy danh sách menu gốc (cấp 0) và eager load tất cả menu con đệ quy
        $treeMenus = MenuModel::where('location', $location)
                    ->where('lang', $lang)
                    ->whereNull('parent_id')
                    ->with('children')
                    ->orderBy('menu_order', 'asc')
                    ->get();

        return view('menus::index', [
            'data'         => $paginatedItems, 
            'treeMenus'    => $treeMenus,
            'pages'        => $pages,
            'posts'        => $posts,
            'categories'   => $categories,
            'tags'         => $tags,
            'folderUpload' => $folderUpload,
            'location'     => $location,
            'lang'         => $lang,
        ]);
    }    

    public function duplicate($id)
    {
        $menu = MenuModel::findOrFail($id);

        $newMenu = $menu->replicate();
        $newMenu->title = $menu->title . ' (Copy)';
        $newMenu->menu_order = $menu->menu_order + 1;
        $newMenu->save();

        return redirect(admin_url(TAXONOMY) . '?' . http_build_query([
            'location' => $newMenu->location ?? 'header',
            'lang'     => $newMenu->lang ?? 'vi'
        ]))->with('success', 'Nhân bản menu thành công!');
    }

    public function store(Request $request)
    {
        if (!$request->filled('lang')) {
            $request->merge(['lang' => 'vi']);
        }
        
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title'      => 'required|string|max:255',
            'slug'       => 'nullable|string|max:255', 
            'icon'       => 'nullable|string|max:255',
            'class'      => 'nullable|string|max:255',
            'target'     => 'nullable|string|max:50',
            'parent_id'  => 'nullable',
            'location'   => 'nullable',
            'lang'       => 'required|string|max:10',
            'type'       => 'required|in:custom,page,post,category,tag', 
        ]);

        $validated = $request->validate($rules);
        
        $parentId = $request->input('parent_id') ?: null;

        if ($validated['type'] !== 'custom') {
            $slug = '#';
        } else {
            $slug = $request->slug ?: '#'; 
        }

        if ($parentId) {
            $parent = MenuModel::find($parentId);
            if ($parent && $parent->lang !== $validated['lang']) {
                return response()->json(['error' => 'Menu cha phải cùng ngôn ngữ.'], 422);
            }
        }

        $objectId = $request->input('object_id');

        $maxOrder = MenuModel::where('location', $validated['location'] ?? 'header')
                            ->where('lang', $validated['lang'])
                            ->max('menu_order');
        $defaultOrder = is_numeric($maxOrder) ? $maxOrder + 1 : 0;

        $menu = MenuModel::create([
            'title'      => $validated['title'],
            'slug'       => $slug,
            'icon'       => $validated['icon'] ?? null,
            'class'      => $validated['class'] ?? null,
            'target'     => $validated['target'] ?? null,
            'menu_order' => $defaultOrder, 
            'parent_id'  => $parentId,
            'active'     => 1, 
            'location'   => $validated['location'] ?? 'header', 
            'lang'       => $validated['lang'],
            'type'       => $validated['type'], 
            'object_id'  => $objectId,
        ]);

        if ($request->expectsJson() || $request->isJson()) {
            return response()->json(['success' => true, 'message' => 'Thêm menu thành công!']);
        }

        return redirect(admin_url(TAXONOMY) . '?' . http_build_query([
            'location' => $menu->location,
            'lang'     => $menu->lang
        ]))->with('success', 'Thêm menu thành công!');
    }

    public function update(Request $request, $id)
    {
        $menu = MenuModel::findOrFail($id);

        if (!$request->filled('lang')) {
            $request->merge(['lang' => $menu->lang ?? 'vi']);
        }

        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title'      => 'required|string|max:255',
            'slug'       => 'nullable|string|max:255',
            'icon'       => 'nullable|string|max:255',
            'class'      => 'nullable|string|max:255',
            'target'     => 'nullable|string|max:50',
            'parent_id'  => 'nullable|exists:bm_menus,id',
            'location'   => 'nullable',
            'lang'       => 'required|string|max:10',
            'type'       => 'required|in:custom,page,post,category,tag', 
        ]);

        $validated = $request->validate($rules);

        if ($validated['type'] !== 'custom') {
            $slug = '#';
        } else {
            $slug = $request->slug ?: '#'; 
        }
        
        if ($request->input('parent_id') === '') {
            $validated['parent_id'] = null;
        }

        $objectId = $request->input('object_id');

        if ($request->parent_id) {
            $parentLang = MenuModel::find($request->parent_id)->lang ?? null;
            if ($parentLang !== $request->lang) {
                return back()->withErrors(['parent_id' => 'Menu cha phải cùng ngôn ngữ.']);
            }
        }
        
        $menu->update([
            'title'      => $validated['title'],
            'slug'       => $slug,
            'icon'       => $validated['icon'] ?? null,
            'class'      => $validated['class'] ?? null,
            'target'     => $validated['target'] ?? null,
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
        MenuModel::where('parent_id', $id)->update(['parent_id' => null]);
        $menu->delete();
        return redirect(admin_url(TAXONOMY))->with('success', 'Xóa menu thành công!');
    }

    protected function bulkAction($request=null)
    {
        if ($request->filled('action')) {
            $action = $request->input('action');
            $location = $request->input('location', 'header');
            $lang = $request->input('lang', 'vi');
            
            $redirectUrl = admin_url(TAXONOMY) . '?' . http_build_query([
                'location' => $location,
                'lang'     => $lang
            ]);

            // Xử lý cập nhật hàng loạt cấu trúc menu (bao gồm cả icon, class, target)
            if ($action === 'update_bulk_structure') {
                $menuItemsData = $request->input('menu_items', []);
                foreach ($menuItemsData as $itemId => $itemData) {
                    MenuModel::where('id', $itemId)->update([
                        'title'      => $itemData['title'] ?? '',
                        'slug'       => $itemData['slug'] ?? '#',
                        'icon'       => $itemData['icon'] ?? null,
                        'class'      => $itemData['class'] ?? null,
                        'target'     => !empty($itemData['target']) ? $itemData['target'] : null,
                        'parent_id'  => !empty($itemData['parent_id']) ? $itemData['parent_id'] : null,
                        'menu_order' => $itemData['menu_order'] ?? 0,
                    ]);
                }
                return redirect($redirectUrl)->with('success', 'Cập nhật cấu trúc menu thành công!');
            }

            if (is_array($request->ids) && count($request->ids) > 0) {
                $notification = '';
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