<?php
namespace BmContent\Plugins\Woocommerce\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmContent\Plugins\Woocommerce\Models\ProductAttributeModel;
use Illuminate\Support\Facades\DB;
use BmContent\Plugins\Woocommerce\Classes\ProductAttributesTableHook;

class ProductAttributesController extends BaseController
{
    public function index(Request $request)
    {
        $query = ProductAttributeModel::with('values');
        $attributesCount = ProductAttributeModel::count();

        // Tìm kiếm
        if ($request->has('search') && $request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where('name', 'like', '%' . $keyword . '%');
        }

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }
        
        $data = $query->paginate(12);

        // Khởi tạo các Hook render bảng dữ liệu riêng cho trang này
        ProductAttributesTableHook::init();

        return view('woocommerce::attributes.index', compact('data', 'attributesCount'));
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
                            ProductAttributeModel::where('id', $id)->delete();
                            $notification = 'Xóa thuộc tính sản phẩm thành công';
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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|alpha_dash|unique:bm_product_attributes,name',
            'label' => 'required|string',
            'slug' => 'nullable|unique:bm_product_attributes,slug',
            'lang' => 'required|string|max:5',
            'translation_group' => 'nullable|integer',
        ]);

        $slugInput = $validated['slug'] ?: $validated['name'];
        $slug = generateUniqueSlug($slugInput, ProductAttributeModel::class);
        
        $attribute = ProductAttributeModel::create([
            'name' => $validated['name'],
            'label' => $validated['label'],
            'slug' => $slug,
        ]);

        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('store_' . TAXONOMY . '_language', $attribute, $validated);

        return redirect(admin_url(TAXONOMY))->with('success', 'Thêm thuộc tính thành công');
    }

    public function edit($id)
    {
        $attribute = ProductAttributeModel::findOrFail($id);
        $attributes = ProductAttributeModel::with('values')->get();
        return view('woocommerce::attributes.edit', compact('attribute', 'attributes'));
    }

    public function update(Request $request, $id)
    {
        $attribute = ProductAttributeModel::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|alpha_dash|unique:bm_product_attributes,name,' . $id,
            'label' => 'required|string',
            'slug' => 'required|alpha_dash|unique:bm_product_attributes,slug,' . $id,
            'lang' => 'required|string|max:5',
            'translation_group' => 'nullable|integer',
        ]);
        
        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('update_' . TAXONOMY . '_language', $attribute, $validated);

        // ==============================
        // 🧩 Xử lý slug
        // ==============================
        $slugInput = $validated['slug'] ?: $validated['name'];
        $slug = generateUniqueSlug($slugInput, ProductAttributeModel::class, $attribute->id);

        $attribute->update([
            'name' => $validated['name'],
            'label' => $validated['label'],
            'slug' => $slug,
        ]);

        return redirect(admin_url(TAXONOMY))->with('success', 'Cập nhật thành công');
    }

    public function delete($id)
    {
        $attribute = ProductAttributeModel::findOrFail($id);
        $attributeId = $attribute->id;
        $attribute->delete();
        do_action('delete_' . TAXONOMY . '_language', $attributeId, TAXONOMY);
        return redirect()->back()->with('success', 'Đã xoá thuộc tính');
    }
}
