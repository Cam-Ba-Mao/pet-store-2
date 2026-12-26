<?php
namespace BmContent\Plugins\Woocommerce\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmContent\Plugins\Woocommerce\Models\ProductCategoryModel;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
class ProductCategoryController extends BaseController
{
    public function index(Request $request)
    {
        $folderUpload = get_folder_upload(PAGENOW);
        $query = ProductCategoryModel::withCount('products')->withCount('children');
        $categoryCount = ProductCategoryModel::count();
        $keyword = trim((string) $request->input('keyword'));

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        // Đưa từ khóa lên đường dẫn để chuyển trang không bị mất
        if ($redirect = $this->redirectPostToGet($request, ['keyword'])) {
            return $redirect;
        }

        // Tìm kiếm thì liệt kê thẳng (danh mục cha có thể không khớp từ khóa), còn lại xếp theo cây cha con
        $flatPages = $keyword !== ''
            ? $query->where('title', 'like', '%' . $keyword . '%')->orderByDesc('created_at')->get()->all()
            : $this->buildFlatList($query->get());

        // Phân trang
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 10;
        $currentItems = array_slice($flatPages, ($currentPage - 1) * $perPage, $perPage);
        $paginatedItems = new LengthAwarePaginator($currentItems, count($flatPages), $perPage);
        $paginatedItems->withPath(url()->current())->appends($request->only('keyword'));

        \BmContent\Plugins\Woocommerce\Classes\ProductCategoryTableHook::init();

        return view('woocommerce::category.index', [
            'data' => $paginatedItems,
            'categoryCount' => $categoryCount,
            'categories' => ProductCategoryModel::orderBy('title')->get(['id', 'title']),
            'folderUpload' => $folderUpload,
        ]);
    }

    public function store(Request $request)
    {
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title' => 'required',
            'slug' => 'nullable|unique:bm_product_categories,slug',
            'description'   => 'nullable|string',
            'thumbnail'   => 'nullable|string',
            'parent_id' => 'nullable|exists:bm_product_categories,id',
        ]);

        // Validation
        $validated = $request->validate($rules);

        $slugInput = $validated['slug'] ?: $validated['title'];
        $slug = generateUniqueSlug($slugInput, ProductCategoryModel::class);

        // Tạo danh mục mới
        $category = ProductCategoryModel::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'thumbnail' => $validated['thumbnail'] ?? null,
            'parent_id' => $validated['parent_id'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('store_' . TAXONOMY . '_language', $category, $validated);

        do_action('save_product_category', $category->id, $category);

        return redirect()->back()->with('success', 'Thêm chuyên mục thành công.');
    }

    public function edit($id)
    {
        $category = ProductCategoryModel::findOrFail($id);
        $categories = ProductCategoryModel::withCount('products')->withCount('children')->get();
        $folderUpload = get_folder_upload(PAGENOW);
        
        return view('woocommerce::category.edit', compact('category', 'categories', 'folderUpload'));
    }

    // HTTP PUT/PATCH Xử lý lưu dữ liệu cập nhật bản ghi
    public function update(Request $request, $id)
    {
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title' => 'required',
            'slug' => 'nullable|unique:bm_product_categories,slug,' . $id, // bỏ qua slug hiện tại
            'description'   => 'nullable|string',
            'thumbnail'   => 'nullable|string',
            'parent_id' => 'nullable|exists:bm_product_categories,id',
        ]);

        // Validation
        $validated = $request->validate($rules);

        $category = ProductCategoryModel::findOrFail($id);

        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('update_' . TAXONOMY . '_language', $category, $validated);
        // ==============================
        // 🧩 Xử lý slug
        // ==============================
        $slugInput = $validated['slug'] ?: $validated['title'];
        $slug = generateUniqueSlug($slugInput, ProductCategoryModel::class, $category->id);

        $category->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'thumbnail' => $validated['thumbnail'] ?? null,
            'parent_id' => $validated['parent_id'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        do_action('save_product_category', $category->id, $category);

        return redirect(admin_url(TAXONOMY))->with('success', 'Chuyên mục đã được cập nhật.');
    }

    public function delete($id)
    {
        $category = ProductCategoryModel::findOrFail($id);
        $categoryId = $category->id;
        if ($category && ($id == get_option('product_category_default'))) {
            return back()->withErrors('Không thể xóa chuyên mục mặc định.');
        }

        $category->delete();
        do_action('delete_' . TAXONOMY . '_language', $categoryId, TAXONOMY);
        return back()->with('success', 'Xóa chuyên mục thành công.');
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
                            ProductCategoryModel::where('id', $id)->delete();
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
