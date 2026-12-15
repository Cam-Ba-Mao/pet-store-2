<?php
namespace BmAdmin\Modules\Page\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\Page\Models\PageModel;
use BmAdmin\Modules\User\Models\BmUser;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;

class PageController extends BaseController
{    
    // HTTP GET Hiển thị danh sách toàn bộ
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'filter_date', 'status', 'action', 'page'])) {
            return $redirect;
        }

        $query = PageModel::with('author'); 
        // 🟢 BẮN HOOK FILTER QUERY TẠI ĐÂY
        $query = apply_filters('admin_' . TAXONOMY . '_query', $query, $request); 

        // Tìm kiếm theo từ khóa và Slug
        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));

            // Nếu là URL → lấy slug cuối
            if (filter_var($keyword, FILTER_VALIDATE_URL)) {
                $path = parse_url($keyword, PHP_URL_PATH);
                $keyword = trim(basename($path), '/');
            }

            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                ->orWhere('slug', 'like', "%{$keyword}%");
            });
        }

        // Danh sách các cột cho phép sắp xếp
        $allowedOrderColumns = [
            'title' => 'title',
            'slug'  => 'slug',
            'date'  => 'created_at', // 👈 Map query param 'date' sang cột 'created_at' trong DB
        ];

        $orderby = $request->input('orderby');
        $order = strtolower($request->input('order')) === 'asc' ? 'asc' : 'desc';

        if ($request->filled('orderby') && isset($allowedOrderColumns[$orderby])) {
            $query->orderBy($allowedOrderColumns[$orderby], $order);
        } else {
            $query->orderBy('created_at', 'desc'); // Mặc định: mới nhất
        }

        // Lọc theo tác giả
        if ($request->filled('author')) {
            $authorID = trim($request->input('author'));
            $query->where('user_id', $authorID);
        }

        // Lọc theo ngày
        if ($request->filled('filter_date')) {
            $now = Carbon::now();
            switch ($request->filter_date) {
                case 'today':
                    $query->whereDate('created_at', $now->toDateString());
                    break;
                case 'yesterday':
                    $query->whereDate('created_at', $now->subDay()->toDateString());
                    break;
                case 'this_week':
                    $query->whereBetween('created_at', [$now->startOfWeek(), $now->endOfWeek()]);
                    break;
                case 'this_month':
                    $query->whereMonth('created_at', $now->month)
                        ->whereYear('created_at', $now->year);
                    break;
                case '7_days_ago':
                    $query->where('created_at', '>=', $now->subDays(7));
                    break;
                case '30_days_ago':
                    $query->where('created_at', '>=', $now->subDays(30));
                    break;
                case '90_days_last':
                    $query->where('created_at', '>=', $now->subDays(90));
                    break;
            }
        }

        if ($request->filled('status')) {
            $statusFilter = $request->status;
            $pageOnFront = get_option('page_on_front');
            // lấy hết để giữ cha-con
            $allPages = PageModel::all()->map(function ($page) use ($pageOnFront) {
                $page->display_slug = ($page->id == $pageOnFront) ? '/' : $page->slug;
                return $page;
            });
            // $allPages = PageModel::all(); // lấy hết để giữ cha-con

            $tree = $this->buildTree($allPages, 0, true); // cho phép show cả trash
            $flatPages = [];
            $this->flattenTree($tree, $flatPages);

            // Lọc những page đúng status
            $filtered = array_filter($flatPages, function ($page) use ($statusFilter) {
                return $page->status === $statusFilter;
            });

            // Phân trang lại
            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $perPage = 20;
            $currentItems = array_slice($filtered, ($currentPage - 1) * $perPage, $perPage);
            $paginatedItems = new LengthAwarePaginator($currentItems, count($filtered), $perPage);
            $paginatedItems->withPath(url()->current());

            \BmAdmin\Modules\Page\Classes\PageTableHook::init();

            return view('page::index', [
                'data' => $paginatedItems
            ]);
        }

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        // Nếu người dùng chủ động sắp xếp (orderby) -> Hiển thị danh sách phẳng theo thứ tự sort, không nhóm cha-con
        if ($request->filled('orderby')) {
            $paginatedItems = $query->paginate(20)->appends($request->query());
            
            // Cập nhật display_slug
            $pageOnFront = get_option('page_on_front');
            $paginatedItems->getCollection()->transform(function ($page) use ($pageOnFront) {
                $page->display_slug = ($page->id == $pageOnFront) ? '/' : $page->slug;
                $page->level = 0; // Đặt level = 0 khi hiển thị dạng phẳng
                return $page;
            });
        } else {
            // Mặc định không sort -> Dựng cây cha-con
            $pageOnFront = get_option('page_on_front');

            $allPages = $query->get()->map(function ($page) use ($pageOnFront) {
                $page->display_slug = ($page->id == $pageOnFront) ? '/' : $page->slug;
                return $page;
            });

            // Xây flat list có indent level
            $flatPages = $this->buildFlatList($allPages);

            // Phân trang
            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $perPage = 20;
            $currentItems = array_slice($flatPages, ($currentPage - 1) * $perPage, $perPage);
            $paginatedItems = new LengthAwarePaginator($currentItems, count($flatPages), $perPage);
            $paginatedItems->withPath(url()->current());
        }

        \BmAdmin\Modules\Page\Classes\PageTableHook::init();

        return view('page::index', [
            'data'          => $paginatedItems,
        ]);
    }

    // HTTP GET Hiển thị form tạo mới
    public function create()
    {
        $templates = bm_get_available_templates();
        $folderUpload = get_folder_upload(TAXONOMY);
        $users = BmUser::all();
        $allPages = PageModel::orderBy('title')->get();
        return view('page::create', compact('templates', 'folderUpload', 'allPages', 'users'));
    }

    // HTTP POST Xử lý lưu dữ liệu tạo mới vào database
    public function store(Request $request)
    {
        // 1. Validate dữ liệu
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title'     => 'required|max:255',
            'slug'      => 'nullable|string|max:255',
            'content'   => 'nullable|string',
            'excerpt'   => 'nullable|string',
            'template'  => 'required',
            'thumbnail' => 'nullable',
            'status'    => 'required|in:draft,publish,trash',
            'parent_id' => 'nullable|exists:bm_pages,id',
            'user_id'   => 'nullable|exists:bm_users,id',
            'created_at' => 'nullable|date_format:d/m/Y H:i',
            'post_password' => 'nullable|string|max:255',
        ]);

        // Validation
        $validated = $request->validate($rules);

        // Chuyển đổi định dạng d/m/Y H:i -> Y-m-d H:i:s chuẩn MySQL
        if (!empty($validated['created_at'])) {
            $validated['created_at'] = Carbon::createFromFormat('d/m/Y H:i', $validated['created_at'])->format('Y-m-d H:i:s');
        } else {
            // Nếu để trống ô Ngày tạo -> Tự động lấy thời gian hiện tại
            $validated['created_at'] = Carbon::now()->toDateTimeString();
        }

        // 2. Xử lý slug unique và GÁN VÀO MẢNG $validated 👈
        $slugSource = $request->filled('slug') ? $request->slug : $request->title;
        $validated['slug'] = generateUniqueSlug($slugSource, PageModel::class);

        // Xử lý parent_id rỗng thành null
        if ($request->filled('parent_id')) {
            $validated['parent_id'] = (int) $request->parent_id;
        } else {
            $validated['parent_id'] = null;
        }
        
        $page = PageModel::create($validated);

        // 5. Lưu translation        
        do_action('store_' . TAXONOMY . '_language', $page, $validated);

        // 🔥 Kích hoạt Hook save_post (Plugin SEO sẽ nhận diện trạng thái tạo mới và cất vào bảng phẳng)
        do_action('save_post', $page->id, $page, true);

        return redirect(admin_url(TAXONOMY, 'edit', $page->id))
            ->with('success', __('page::page.Đã thêm Trang thành công !'));
    }

    // HTTP GET Hiển thị chi tiết một bản ghi cụ thể
    public function edit($id)
    {
        $page = PageModel::findOrFail($id);
        $templates = bm_get_available_templates();
        $folderUpload = get_folder_upload(TAXONOMY);
        $users = BmUser::all();
        $allPages = PageModel::orderBy('title')->get();  
        $lockService = new \BmAdmin\Core\Services\MetaLockService(TAXONOMY);
        $lockInfo = $lockService->getLockInfo($id);

        if ($lockService->shouldLock($lockInfo['locked_time'], $lockInfo['locked_by_id'])) {
            $lockService->updateLock($id);
        }
        
        return view('page::edit', [
            'templates' => $templates,
            'folderUpload' => $folderUpload,
            'allPages' => $allPages,
            'page' => $page,
            'users' => $users,
            'isLocked' => $lockInfo['is_locked'],
            'lockingUser' => $lockInfo['locking_user'],
        ]);
    }

    // HTTP PUT/PATCH Xử lý lưu dữ liệu cập nhật bản ghi
    public function update(Request $request, $id)
    {
        $page = PageModel::findOrFail($id);
        
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title' => 'required|max:255',
            'slug'      => 'nullable|string|max:255',
            'content'   => 'nullable|string',
            'excerpt'   => 'nullable|string',
            'template' => 'required',
            'thumbnail' => 'nullable',
            'status' => 'required|in:draft,publish,trash',
            'parent_id' => 'nullable|exists:bm_pages,id|not_in:' . $id, // không được chọn chính nó làm cha
            'user_id' => 'nullable|exists:bm_users,id',
            'created_at' => 'nullable|date_format:d/m/Y H:i',
            'post_password' => 'nullable|string|max:255',
        ]);

        // Validation
        $validated = $request->validate($rules);
        // Chuyển đổi định dạng d/m/Y H:i:s -> Y-m-d H:i:s chuẩn MySQL
        if (!empty($validated['created_at'])) {
            $validated['created_at'] = Carbon::createFromFormat('d/m/Y H:i', $validated['created_at'])->format('Y-m-d H:i:s');
        } else {
            // Nếu để trống khi update -> Bỏ qua không overwrite hoặc lấy lại ngày tạo cũ
            unset($validated['created_at']);
        }

        // 2. Xử lý slug unique (Truyền thêm $id để loại trừ chính trang hiện tại)
        $slugInput = $request->slug ?: $request->title;
        $validated['slug'] = generateUniqueSlug($slugInput, PageModel::class, $id);

        // Xử lý parent_id rỗng thành null
        $validated['parent_id'] = $request->filled('parent_id') ? (int) $request->parent_id : null;
            
        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('update_' . TAXONOMY . '_language', $page, $validated);

        $page->update($validated);

        // 🔥 Kích hoạt Hook save_post (Plugin SEO hứng hành động cập nhật để đồng bộ bảng phẳng)
        do_action('save_post', $page->id, $page, false);

        return redirect()->back()->with('success', __('page::page.Cập nhật Trang thành công!'));
    }

    // 1. Phương thức Dọn dẹp sạch thùng rác
    public function empty_trash(Request $request)
    {
        $trashPages = PageModel::where('status', 'trash')->get();

        foreach ($trashPages as $page) {
            // Gán lại parent_id cho các trang con
            PageModel::where('parent_id', $page->id)->update(['parent_id' => null]);
            // Xóa bản dịch
            do_action('delete_' . TAXONOMY . '_language', $page->id, TAXONOMY);
            // Xóa trang khỏi database
            $page->delete();
        }

        return redirect(admin_url(TAXONOMY, 'index'))->with('success', __('page::page.Đã dọn dẹp sạch thùng rác!'));
    }

    // 2. Cập nhật phương thức delete()
    public function delete(Request $request, $id)
    {
        $page = PageModel::findOrFail($id);
        $pageId = $page->id;
        $wasTrash = ($page->status === 'trash');
        
        // Gán lại parent_id cho các con
        PageModel::where('parent_id', $id)->update(['parent_id' => null]);
        $page->delete();

        // Xóa bản dịch
        do_action('delete_' . TAXONOMY . '_language', $pageId, TAXONOMY);

        $queryParams = \Illuminate\Support\Arr::except($request->query(), ['_token', '_method', 'id', 'do', 'action']);

        // Nếu xóa ở trang thùng rác
        if ($wasTrash || $request->query('status') === 'trash' || $request->input('from_trash') == '1') {
            $remainingTrashCount = PageModel::where('status', 'trash')->count();
            if ($remainingTrashCount > 0) {
                return redirect(admin_url(TAXONOMY, 'index', array_merge($queryParams, ['status' => 'trash'])))
                    ->with('success', __('page::page.Đã xóa vĩnh viễn trang!'));
            }
        }

        return redirect(admin_url(TAXONOMY, 'index', $queryParams))->with('success', __('page::page.Đã xoá trang!'));
    }

    // 3. Cập nhật phương thức bulkAction()
    protected function bulkAction($request = null)
    {
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'publish':
                            PageModel::whereIn('id', $request->ids)->update(['status' => 'publish']);
                            $notification = __('page::page.Đã xuất bản Trang thành công');
                            break;
                        case 'restore':
                        case 'draft':
                            PageModel::whereIn('id', $request->ids)->update(['status' => 'draft']);
                            $notification = __('page::page.Đã chuyển nháp Trang thành công');
                            break;
                        case 'trash':
                            PageModel::whereIn('id', $request->ids)->update(['status' => 'trash']);
                            $notification = __('page::page.Đã chuyển Trang vô thùng rác thành công');
                            break;
                        case 'delete':
                            foreach ($request->ids as $pageId) {
                                PageModel::where('parent_id', $pageId)->update(['parent_id' => null]);
                                do_action('delete_' . TAXONOMY . '_language', $pageId, TAXONOMY);
                            }
                            PageModel::whereIn('id', $request->ids)->delete();
                            $notification = __('page::page.Đã xóa Trang thành công');
                            break;
                        default:
                            return redirect(admin_url(TAXONOMY, 'index', $request->query()))->with('error', __('admin::global.Hành động không hợp lệ'));
                    }
                }

                $queryParams = \Illuminate\Support\Arr::except($request->query(), ['action', 'ids', 'do']);

                // Nếu thực hiện hành động xóa vĩnh viễn / khôi phục ở tab thùng rác
                if ($request->query('status') === 'trash' || $request->input('status') === 'trash') {
                    $remainingTrash = PageModel::where('status', 'trash')->count();
                    if ($remainingTrash > 0) {
                        return redirect(admin_url(TAXONOMY, 'index', array_merge($queryParams, ['status' => 'trash'])))->with('success', $notification);
                    }
                }

                // Kiểm tra thông minh: Nếu đang ở tab trạng thái cụ thể và tab đó đã hết sạch bản ghi thì mới về trang mặc định
                if (in_array($action, ['publish', 'draft', 'trash', 'restore']) && $request->filled('status')) {
                    $currentStatus = $request->query('status');
                    $remainingCount = PageModel::where('status', $currentStatus)->count();
                    if ($remainingCount === 0) {
                        unset($queryParams['status']);
                    }
                }

                return redirect(admin_url(TAXONOMY, 'index', $queryParams))->with('success', $notification);
            } else {
                return redirect(admin_url(TAXONOMY, 'index', $request->query()))->with('error', __('admin::global.Vui lòng chọn ít nhất một mục để thực hiện thao tác'));
            }
        }
    }

    public function action(Request $request, $action = null, $id = null) {
        $page = PageModel::find($id);
        if(empty($page)) {
            return redirect(admin_url(TAXONOMY, 'index', $request->query()))->with('error', __('page::page.Page không tồn tại'));
        }
        switch($action) {
            case 'publish':
            case 'trash': 
            case 'draft': 
                $page->update([
                    'status' => $action
                ]);
            break;
            case 'restore': 
                $page->update([
                    'status' => 'draft'
                ]);
            break;
             case 'editjs':
                if ($request->ajax()) {
                    if (! $request->submitted) {
                        $users = BmUser::all();
                        $rowHtml = view('page::_editjs', compact('page', 'users'))->render();
                        return response()->json([
                            'template' => $rowHtml,
                            'action' => (string) admin_url(TAXONOMY, 'action', ['do' => 'editjs', 'id' => $id]),
                            'userid' => session('user_id'),
                        ]);
                    } else {                        
                        // Tự động tạo slug từ title
                        $slugInput = $request->input('new_slug') ?: $request->input('new_title');
                        // Kiểm tra slug đã tồn tại chưa
                        $slug = generateUniqueSlug($slugInput, PageModel::class, $page->id);

                        // Update các field khác
                        $page->update([
                            'title'       => $request->input('new_title'),
                            'slug' => $slug,
                            'status' => $request->input('new_post_status'),
                            'user_id'=> $request->input('new_author'), 
                        ]);

                        return response()->json([
                            'success' => true,
                            'message' => __('page::page.Cập nhật Trang thành công.')
                        ]);
                    }
                }
            break;
        }

        $queryParams = \Illuminate\Support\Arr::except($request->query(), ['do', 'id', 'action', 'publish', 'draft', 'trash']);

        // Kiểm tra thông minh: Nếu thao tác đơn làm tab hiện tại hết sạch bản ghi thì mới thoát khỏi tab đó
        if (in_array($action, ['publish', 'draft', 'trash', 'restore']) && $request->filled('status')) {
            $currentStatus = $request->query('status');
            $remainingCount = PageModel::where('status', $currentStatus)->count();
            if ($remainingCount === 0) {
                unset($queryParams['status']);
            }
        }

        return redirect(admin_url(TAXONOMY, 'index', $queryParams))->with('success', __('page::page.Cập nhật Trang thành công.'));
    }
}