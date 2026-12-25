<?php
namespace BmContent\Plugins\Woocommerce\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmContent\Plugins\Woocommerce\Models\ProductAttributeModel;
use BmContent\Plugins\Woocommerce\Models\ProductAttributeValueModel;
use BmContent\Plugins\Woocommerce\Classes\ProductAttributeValueTableHook;

class ProductAttributeValueController extends BaseController
{    
    public function index($id, Request $request)
    {
        $attribute = ProductAttributeModel::findOrFail($id);

        $values = ProductAttributeValueModel::where('attribute_id', $id)
            ->orderBy('sort_order')
            ->paginate(15);

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        // Khởi tạo các Hook render bảng dữ liệu riêng cho trang này
        ProductAttributeValueTableHook::init();

        return view('woocommerce::attribute_value.index', compact('attribute', 'values'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'value' => 'required|string|max:255',
            'sort_order' => 'nullable|numeric',
        ]);

        // Nếu không nhập sort_order thì tự động tính
        $sortOrder = $request->sort_order;
        if ($sortOrder === null || $sortOrder === '') {
            $maxSortOrder = ProductAttributeValueModel::where('attribute_id', $request->attributeId)->max('sort_order');
            $sortOrder = $maxSortOrder + 1;
        }

        ProductAttributeValueModel::create([
            'attribute_id' => $request->attributeId,
            'value' => $request->value,
            'sort_order' => $sortOrder,
        ]);

        return redirect()->back()->with('success', 'Đã thêm giá trị mới');
    }

    public function edit(Request $request)
    {
        $valueId = $request->query('valueId');
        $id = $request->query('attributeId');
        $attribute = ProductAttributeModel::findOrFail($id);
        $value = ProductAttributeValueModel::where('attribute_id', $id)->findOrFail($valueId);
        
        return view('woocommerce::attribute_value.edit', compact('attribute', 'value'));
    }

    public function update(Request $request)
    {
        $valueId = $request->query('valueId');
        $id = $request->query('attributeId');
        $value = ProductAttributeValueModel::where('attribute_id', $id)->findOrFail($valueId);
        $value->update($request->only(['value', 'sort_order']));
        return redirect(admin_url('product/attributes', 'value', $id))->with('success', 'Đã cập nhật giá trị');
    }

    public function delete(Request $request)
    {
        $valueId = $request->query('valueId');
        $id = $request->query('attributeId');
        $value = ProductAttributeValueModel::where('attribute_id', $id)->findOrFail($valueId);
        $value->delete();
        return redirect()->back()->with('success', 'Đã xóa giá trị');
    }

    protected function bulkAction($request=null)
    {
        $attributeId = $request->input('attributeId');

        if ($request->filled('action')) {
            // Hành động hàng loạt
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids) && count($request->ids) > 0) {
                switch ($action) {
                    case 'delete':
                        ProductAttributeValueModel::where('attribute_id', $attributeId)
                            ->whereIn('id', $request->ids)
                            ->delete();
                        $notification = 'Đã xóa giá trị thuộc tính thành công.';
                        break;
                    default:
                        return redirect()->back()->with('error', 'Hành động không hợp lệ');
                }

                return redirect()->back()->with('success', $notification);

            } else {
                return redirect()->back()->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }
    }
}
