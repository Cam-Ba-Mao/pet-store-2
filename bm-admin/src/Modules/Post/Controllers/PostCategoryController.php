<?php
namespace BmAdmin\Modules\Post\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Modules\Post\Models\PostCategoryModel;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PostCategoryController extends BaseController
{
    public function index(Request $request)
    {
        $query = PostCategoryModel::withCount('posts')->withCount('children');
        $query = apply_filters('admin_' . TAXONOMY . '_query', $query, $request);
        $categoryCount = PostCategoryModel::count();
        $keyword = trim((string) $request->input('keyword'));

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        // Đưa từ khóa lên đường dẫn để chuyển trang không bị mất
        if ($redirect = $this->redirectPostToGet($request, ['keyword'])) {
            return $redirect;
        }

        $categories = $query->get();

        // Tìm kiếm thì liệt kê thẳng (danh mục cha có thể không khớp từ khóa), còn lại xếp theo cây cha con
        $flatPages = $keyword !== ''
            ? $query->where('title', 'like', '%' . $keyword . '%')->orderByDesc('created_at')->get()->all()
            : $this->buildFlatList($categories);

        // Phân trang
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $currentItems = array_slice($flatPages, ($currentPage - 1) * $perPage, $perPage);
        $paginatedItems = new LengthAwarePaginator($currentItems, count($flatPages), $perPage);
        $paginatedItems->withPath(url()->current())->appends($request->only('keyword'));
        $folderUpload = get_folder_upload();

        \BmAdmin\Modules\Post\Classes\PostCategoryTableHook::init();
    
        return view('post::category.index', [
            'data' => $paginatedItems,
            'categoryCount' => $categoryCount,
            'categories' => $categories->sortBy('title'),
            'folderUpload' => $folderUpload,
        ]);
    }

    public function store(Request $request)
    {
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title' => 'required',
            'slug'      => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'thumbnail'   => 'nullable|string',
            'parent_id' => 'nullable|exists:bm_post_categories,id',
        ]);

        // Validation
        $validated = $request->validate($rules);

        $slugInput = $validated['slug'] ?: $validated['title'];
        $slug = generateUniqueSlug($slugInput, PostCategoryModel::class);

        // Tạo danh mục mới
        $category = PostCategoryModel::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'thumbnail' => $validated['thumbnail'],
            'parent_id' => $validated['parent_id'] ?? null,
        ]);

        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('store_' . TAXONOMY . '_language', $category, $validated);

        // Bắn action lưu SEO cho Category
        do_action('save_category', $category->id, $category);

        return redirect()->back()->with('success', 'Thêm chuyên mục thành công.');
    }

    public function edit($id)
    {
        $category = PostCategoryModel::findOrFail($id);
        $categories = PostCategoryModel::withCount('posts')->withCount('children')->get();
        $folderUpload = get_folder_upload();

        return view('post::category.edit', compact('category', 'categories', 'folderUpload'));
    }

    // HTTP PUT/PATCH Xử lý lưu dữ liệu cập nhật bản ghi
    public function update(Request $request, $id)
    {
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title' => 'required',
            'slug'      => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'thumbnail'   => 'nullable|string',
            'parent_id' => 'nullable|exists:bm_post_categories,id',
        ]);

        // Validation
        $validated = $request->validate($rules);

        $category = PostCategoryModel::findOrFail($id);

        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('update_' . TAXONOMY . '_language', $category, $validated);

        // ==============================
        // 🧩 Xử lý slug
        // ==============================
        $slugInput = $validated['slug'] ?: $validated['title'];
        $slug = generateUniqueSlug($slugInput, PostCategoryModel::class, $category->id);

        // ==============================
        // 💾 Cập nhật dữ liệu
        // ==============================
        $category->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'thumbnail' => $validated['thumbnail'],
            'parent_id' => $validated['parent_id'] ?? null,
        ]);

        // Bắn action lưu SEO cho Category
        do_action('save_category', $category->id, $category);

        return redirect(admin_url(TAXONOMY))
            ->with('success', 'Chuyên mục đã được cập nhật.');
    }

    public function delete($id)
    {
        $category = PostCategoryModel::findOrFail($id);
        $categoryId = $category->id;

        if ($category && ($id == get_option('category_default'))) {
            return back()->withErrors('Không thể xóa chuyên mục mặc định.');
        }        

        // Xóa bản ghi chính
        $category->delete();

        // Xóa bản dịch
        do_action('delete_' . TAXONOMY . '_language', $categoryId, TAXONOMY);
        
        return back()->with('success', 'Xóa chuyên mục thành công.');
    }

    public function action(Request $request, $action = null, $id = null)
    {
        $category = PostCategoryModel::findOrFail($id);
        $colspan = $request->input('colspan');

        if($action == 'editjs' && $request->ajax()) {
            if (! $request->submitted) {
                $rowHtml = view('post::category._editjs', compact('category', 'colspan'))->render();
                return response()->json([
                    'template' => $rowHtml,
                    'action' => (string) admin_url(TAXONOMY, 'action', ['do' => 'editjs', 'id' => $id], TYPENOW),
                    'userid' => session('user_id'),
                ]);
            } 

            // Tự động tạo slug từ title
            $slugInput = $request->input('new_slug') ?: $request->input('new_title');
            // Kiểm tra slug đã tồn tại chưa
            $slug = generateUniqueSlug($slugInput, PostCategoryModel::class, $category->id);
            // dd($slug);

            // Update các field khác
            $category->update([
                'title' => $request->input('new_title'),
                'slug' => $slug,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật danh mục thành công.'
            ]);
        }
    }

    protected function bulkAction($request=null)
    {
        // Hành động hàng loạt
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'delete':
                            PostCategoryModel::where('id', $id)->delete();
                            $notification = 'Xóa chuyên mục thành công';
                            break;
                        default:
                            return redirect(admin_url(TAXONOMY))->with('error', 'Hành động không hợp lệ');
                    }
                }
                return redirect(admin_url(TAXONOMY))->with('success', $notification);
            } else {
                return redirect(admin_url(TAXONOMY))->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }
    }
}
