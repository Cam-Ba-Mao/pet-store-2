<?php
namespace BmContent\Plugins\Woocommerce\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Carbon\Carbon;
use BmContent\Plugins\Woocommerce\Models\ProductModel;
use BmContent\Plugins\Woocommerce\Models\ProductImageModel;
use BmContent\Plugins\Woocommerce\Models\ProductVariationModel;
use BmContent\Plugins\Woocommerce\Models\ProductVariationValueModel;
use BmContent\Plugins\Woocommerce\Models\ProductAttributeModel;
use BmContent\Plugins\Woocommerce\Models\ProductAttributeValueModel;
use BmContent\Plugins\Woocommerce\Models\ProductCategoryModel;
use BmAdmin\Modules\User\Models\BmUser;

class ProductController extends BaseController
{
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'cat_id', 'filter_date', 'status', 'action'])) {
            return $redirect;
        }

        $postQuery = ProductModel::with('categories');
        $categories = ProductCategoryModel::all();

        // Mặc định ẩn sản phẩm có trạng thái 'trash' nếu không có filter
        if ($request->filled('status')) {
            $postQuery->where('status', $request->status);
        } else {
            $postQuery->where('status', '!=', 'trash');
        }
            
        // Tìm kiếm theo từ khóa và Slug
        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));

            // Nếu là URL → lấy slug cuối
            if (filter_var($keyword, FILTER_VALIDATE_URL)) {
                $path = parse_url($keyword, PHP_URL_PATH);
                $keyword = trim(basename($path), '/');
            }

            $postQuery->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                ->orWhere('slug', 'like', "%{$keyword}%");
            });
        }

        // Lọc theo chuyên mục
        if ($request->filled('cat_id') && $request->cat_id != 0) {
            $postQuery->whereHas('categories', function ($q) use ($request) {
                $q->where('id', $request->cat_id);
            });
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $postQuery->orderBy($request->input('orderby'), $request->input('order'));
        } else {
            $postQuery->orderBy('created_at', 'desc'); // Mặc định: mới nhất
        }

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        // Lọc theo ngày
        if ($request->filled('filter_date')) {
            $now = Carbon::now();
            switch ($request->filter_date) {
                case 'today':
                    $postQuery->whereDate('created_at', $now->toDateString());
                    break;
                case 'yesterday':
                    $postQuery->whereDate('created_at', $now->subDay()->toDateString());
                    break;
                case 'this_week':
                    $postQuery->whereBetween('created_at', [$now->startOfWeek(), $now->endOfWeek()]);
                    break;
                case 'this_month':
                    $postQuery->whereMonth('created_at', $now->month)
                        ->whereYear('created_at', $now->year);
                    break;
                case '7_days_ago':
                    $postQuery->where('created_at', '>=', $now->subDays(7));
                    break;
                case '30_days_ago':
                    $postQuery->where('created_at', '>=', $now->subDays(30));
                    break;
                case '90_days_last':
                    $postQuery->where('created_at', '>=', $now->subDays(90));
                    break;
            }
        }

        // Phân trang
        $data = $postQuery->latest()->paginate(12)->appends($request->query());

        admin_context([
            'data' => $data,
            'categories' => $categories,
        ]);

        \BmContent\Plugins\Woocommerce\Classes\ProductTableHook::init();

        return view('woocommerce::index', compact('data'));
    }

    public function create()
    {
        $categories = ProductCategoryModel::all();
        $folderUpload = get_folder_upload(PAGENOW);
        $attributes = ProductAttributeModel::with('values')->get(); // Lấy thuộc tính + các giá trị thuộc tính
        $allProducts = ProductModel::orderBy('title')->get();
        $users = BmUser::all();
        return view('woocommerce::create', compact('categories', 'folderUpload', 'attributes', 'allProducts', 'users'));
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $slugInput = $request->slug ?: $request->title;
        $data['slug'] = generateUniqueSlug($slugInput, \BmContent\Plugins\Woocommerce\Models\ProductModel::class);
        $data['price'] = format_price($request->price);
        $data['sale_price'] = format_price($request->sale_price);
        $data['manage_stock'] = $request->has('manage_stock');
        $data['stock_quantity'] = $request->has('manage_stock') ? $request->input('stock_quantity', 0) : 0;
        $product = ProductModel::create($data);

        // Nếu không nhập SKU, tạo tự động theo định dạng SKU-dd/mm/yyyy-id
        if (empty($request->sku)) {
            $sku = 'SKU' . now()->format('dmY') . $product->id;
            $product->update(['sku' => $sku]);
        }

        do_action('store_' . TAXONOMY . '_language', $product, $request);

        // Gán chuyên mục nếu có, sync() sẽ tự động thêm hoặc xóa trong bảng trung gian product_categories.
        $product->categories()->sync($request->input('cat_list', []));

        // Gán giá trị thuộc tính
        if ($request->filled('attributes')) {
            foreach ($request->input('attributes') as $attributeId => $valueIds) {
                if (is_array($valueIds)) {
                    foreach ($valueIds as $valueId) {
                        if (!empty($valueId)) {
                            $product->attributeValues()->attach($valueId, ['attribute_id' => $attributeId]);
                        }
                    }
                }
            }
        }

        // Nếu là sản phẩm biến thể thì xử lý variations
        if ($request->input('type') === 'variable' && $request->has('variations')) {
            foreach ($request->input('variations') as $variationData) {
                $variationData['manage_stock'] = isset($variationData['manage_stock']) ? 1 : 0;
                $variationData['stock_quantity'] = $variationData['manage_stock'] ? ($variationData['stock_quantity'] ?? 0) : 0;

                // Tạo SKU tự động nếu không có
                if (empty($variationData['sku']) && isset($variationData['attributes']) && is_array($variationData['attributes'])) {
                    $attributeNames = [];

                    foreach ($variationData['attributes'] as $attributeId => $attributeValueId) {
                        $value = ProductAttributeValueModel::find($attributeValueId);
                        if ($value) {
                            $attributeNames[] = Str::upper(Str::slug($value->value, '-'));
                        }
                    }

                    $variationData['sku'] = $product->sku . '-' . implode('-', $attributeNames);
                }

                // Kiểm tra SKU trùng
                if (!empty($variationData['sku'])) {
                    $exists = ProductVariationModel::where('sku', $variationData['sku'])->exists();
                    if ($exists) {
                        return back()->with('error', 'SKU đã tồn tại: ' . $variationData['sku']);
                    }
                }

                // Tạo biến thể
                $variation = ProductVariationModel::create(array_merge($variationData, [
                    'parent_product_id' => $product->id,
                ]));

                // Gắn attribute values
                if ($variation && isset($variationData['attributes'])) {
                    foreach ($variationData['attributes'] as $attributeId => $attributeValueId) {
                        ProductVariationValueModel::create([
                            'variation_id' => $variation->id,
                            'attribute_id' => $attributeId,
                            'attribute_value_id' => $attributeValueId,
                        ]);
                    }
                }
            }
        }

        return redirect(admin_url(TAXONOMY, 'edit', $product->id))->with('success', 'Đã tạo sản phẩm thành công.');
    }

    private function generateCombinations($arrays)
    {
        $result = [[]];

        foreach ($arrays as $attributeId => $valueIds) {
            $newResult = [];

            foreach ($result as $combination) {
                foreach ($valueIds as $valueId) {
                    $newCombination = $combination;
                    $newCombination[$attributeId] = $valueId; // ✅ giữ lại attributeId là key
                    $newResult[] = $newCombination;
                }
            }

            $result = $newResult;
        }

        return $result;
    }

    public function generateVariations(Request $request, $id)
    {
        $product = ProductModel::with('variations.variationValues')->findOrFail($id);

        $attributeValues = $request->input('attribute_values', []);
        if (empty($attributeValues)) {
            return back()->with('error', 'Không có thuộc tính nào để tạo biến thể.');
        }

        $combinations = $this->generateCombinations($attributeValues);

        foreach ($combinations as $combination) {
            // Kiểm tra trùng
            $exists = $product->variations->contains(function ($variation) use ($combination) {
                $matched = 0;
                foreach ($combination as $attrId => $valueId) {
                    $has = $variation->variationValues->contains(function ($vv) use ($attrId, $valueId) {
                        return $vv->attribute_id == $attrId && $vv->attribute_value_id == $valueId;
                    });
                    if ($has) $matched++;
                }
                return $matched === count($combination);
            });

            if (!$exists) {
                // ✅ Lấy tên các attribute_value (VD: RED, S)
                $attributeNames = [];
                foreach ($combination as $attributeId => $valueId) {
                    $value = ProductAttributeValueModel::find($valueId);
                    if ($value) {
                        $attributeNames[] = Str::upper(str_slug($value->value)); // VD: RED, S
                    }
                }

                // ✅ Tạo SKU
                $baseSku = $product->sku ?: 'SKU' . date('dmY') . $product->id;
                $autoSku = $baseSku . '-' . implode('-', $attributeNames);

                // Kiểm tra trùng SKU
                $skuExists = ProductVariationModel::where('sku', $autoSku)->exists();
                if ($skuExists) {
                    $autoSku .= '-' . uniqid(); // nếu trùng, thêm mã ngẫu nhiên
                }

                // ✅ Tạo biến thể
                $variation = ProductVariationModel::create([
                    'parent_product_id' => $product->id,
                    'sku' => $autoSku,
                    'price' => 0,
                    'sale_price' => 0,
                    'manage_stock' => 0,
                    'stock_quantity' => 0,
                    'stock_status' => 'instock',
                    'thumbnail' => null,
                ]);

                // ✅ Gắn các attribute cho biến thể
                foreach ($combination as $attributeId => $valueId) {
                    ProductVariationValueModel::create([
                        'variation_id' => $variation->id,
                        'attribute_id' => $attributeId,
                        'attribute_value_id' => $valueId,
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', 'Đã tạo các biến thể tự động.');
    }

    public function edit($id)
    {
        $product = ProductModel::with(['attributeValues', 'variations.variationValues'])->findOrFail($id);
        $categories = ProductCategoryModel::all();
        $images = ProductImageModel::where('product_id', $id)->orderBy('sort_order')->get();
        // $attribute = ProductModel::with('attributes')->where('product_id', $id)->get();
        $attributes = ProductAttributeModel::with('values')->get();
        // Chuyển hình ảnh sang định dạng phù hợp với helper
        $gallery = $images->map(function ($img) {
            return [
                'title' => pathinfo($img->image_url, PATHINFO_FILENAME),
                'value' => $img->image_url,
            ];
        })->toArray();

        $folderUpload = get_folder_upload(PAGENOW);

        $lockService = new \BmAdmin\Core\Services\MetaLockService(PAGENOW);
        $lockInfo = $lockService->getLockInfo($id);

        if ($lockService->shouldLock($lockInfo['locked_time'], $lockInfo['locked_by_id'])) {
            $lockService->updateLock($id);
        }
        
        return view('woocommerce::edit', [
            'product' => $product,
            'categories' => $categories,
            'gallery' => $gallery,
            'attributes' => $attributes,
            'folderUpload' => $folderUpload,
            'isLocked' => $lockInfo['is_locked'],
            'lockingUser' => $lockInfo['locking_user'],
            'allProducts' => ProductModel::get(['id', 'title']),
            'users' => BmUser::all(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $product = ProductModel::with('variations.variationValues')->findOrFail($id);

        $oldType = $product->type;
        $newType = $request->input('type', 'simple'); // fallback nếu không có input

        // Nếu chuyển từ variable sang simple thì xóa toàn bộ biến thể
        if ($oldType === 'variable' && $newType === 'simple') {
            foreach ($product->variations as $variation) {
                $variation->variationValues()->delete(); // Xóa bảng trung gian bm_product_variation_values
                $variation->delete(); // Xóa dòng trong bm_product_variations
            }
        }

        // Xóa biến thể bị đánh dấu
        if ($request->has('deleted_variations')) {
            foreach ($request->input('deleted_variations') as $variationId) {
                $variation = ProductVariationModel::find($variationId);
                if ($variation && $variation->parent_product_id == $product->id) {
                    $variation->variationValues()->delete(); // Xóa bảng trung gian
                    $variation->delete(); // Xóa chính biến thể
                }
            }
        }

        // Cập nhật sản phẩm chính
        $data = $request->all();
        $slugInput = $request->slug ?: $request->title;
        $data['slug'] = generateUniqueSlug($slugInput, \BmContent\Plugins\Woocommerce\Models\ProductModel::class, $product->id);
        $data['price'] = format_price($request->price);
        $data['sale_price'] = format_price($request->sale_price);
        $data['manage_stock'] = $request->has('manage_stock');
        $data['stock_quantity'] = $request->has('manage_stock') ? $request->input('stock_quantity', 0) : 0;
        $data['type'] = $newType;

        if (!empty($data['sku'])) {
            $exists = ProductModel::where('sku', $data['sku'])
                ->where('id', '!=', $product->id)
                ->exists();

            if ($exists) {
                return back()->with('error', 'SKU đã tồn tại.');
            }
        }

        $product->update($data);

        // Nếu là sản phẩm biến thể thì xử lý variations
        if ($newType === 'variable' && $request->has('variations')) {
            foreach ($request->input('variations') as $variationData) {
                $variationData['manage_stock'] = isset($variationData['manage_stock']) ? 1 : 0;
                $variationData['stock_quantity'] = $variationData['manage_stock'] ? ($variationData['stock_quantity'] ?? 0) : 0;

                // Tạo SKU tự động nếu không có
                if (empty($variationData['sku']) && isset($variationData['attributes']) && is_array($variationData['attributes'])) {
                    $attributeNames = [];

                    foreach ($variationData['attributes'] as $attributeId => $attributeValueId) {
                        $value = ProductAttributeValueModel::find($attributeValueId);
                        if ($value) {
                            $attributeNames[] = Str::upper(Str::slug($value->value, '-')); // VD: RED, S
                        }
                    }
                    $variationData['sku'] = $product->sku . '-' . implode('-', $attributeNames);
                }

                // Kiểm tra SKU trùng
                if (!empty($variationData['sku'])) {
                    $exists = ProductVariationModel::where('sku', $variationData['sku'])
                        ->where('id', '!=', $variationData['id'] ?? 0)
                        ->exists();

                    if ($exists) {
                        return back()->with('error', 'SKU đã tồn tại: ' . $variationData['sku']);
                    }
                }

                // Tạo/sửa variation
                if (!empty($variationData['id'])) {
                    $variation = ProductVariationModel::find($variationData['id']);
                    if ($variation) {
                        $variation->update($variationData);
                    }
                } else {
                    $variation = ProductVariationModel::create(array_merge($variationData, ['parent_product_id' => $product->id]));
                }

                // Gắn attribute values
                if ($variation && isset($variationData['attributes'])) {
                    ProductVariationValueModel::where('variation_id', $variation->id)->delete();
                    foreach ($variationData['attributes'] as $attributeId => $attributeValueId) {
                        ProductVariationValueModel::create([
                            'variation_id' => $variation->id,
                            'attribute_id' => $attributeId,
                            'attribute_value_id' => $attributeValueId,
                        ]);
                    }
                }
            }
        }

        // Thuộc tính chung
        $product->attributeValues()->detach();
        if ($request->filled('attributes')) {
            foreach ($request->input('attributes') as $attributeId => $valueIds) {
                if (is_array($valueIds)) {
                    foreach ($valueIds as $valueId) {
                        if (!empty($valueId)) {
                            $product->attributeValues()->attach($valueId, ['attribute_id' => $attributeId]);
                        }
                    }
                }
            }
        }

        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('update_' . TAXONOMY . '_language', $product, $request);

        // Danh mục
        $product->categories()->sync($request->input('cat_list', []));

        // Xử lý gallery
        if ($request->has('gallerys')) {
            ProductImageModel::where('product_id', $product->id)->delete();

            if ($request->has('gallery') && is_array($request->gallery)) {
                foreach ($request->gallery as $index => $img) {
                    ProductImageModel::create([
                        'product_id' => $product->id,
                        'image_url' => $img['value'] ?? '',
                        'title' => $img['title'] ?? '',
                        'sort_order' => $index,
                    ]);
                }
            }
        }

        // ==========================================
        // 🔁 Xử lý lưu Noindex vào Page Meta
        // ==========================================
        // Nếu checkbox không được tích, $request->noindex sẽ không tồn tại.
        // Ta lưu '1' nếu có tích, và '0' (hoặc xóa) nếu không tích.
        $noindex_value = $request->has('noindex') ? '1' : '0';
        update_product_meta($product->id, 'noindex', $noindex_value);

        return redirect()->back()->with('success', 'Cập nhật sản phẩm thành công.');
    }

    public function delete($id)
    {
        $product = ProductModel::findOrFail($id);
        $productId = $product->id;
        $product->delete();
        do_action('delete_' . TAXONOMY . '_language', $productId, TAXONOMY);

        return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Đã xoá sản phẩm.');
    }

    public function action($action, $id) {
        $post = ProductModel::find($id);

        if(empty($post)) {
            return redirect(admin_url(TAXONOMY, 'index'))->with('error', 'Sản phẩm không tồn tại');
        }

        switch($action) {
            case 'publish':
            case 'trash': 
            case 'draft': 
                $post->update([
                    'status' => $action
                ]);
            break;
            case 'restore': 
                $post->update([
                    'status' => 'draft'
                ]);
            break;
        }
        return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Cập nhật sản phẩm thành công.');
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
                        case 'publish':
                            ProductModel::whereIn('id', $request->ids)->update(['status' => 'publish']);
                            $notification = 'Đã xuất bản sản phẩm thành công';
                            break;
                        case 'restore':
                        case 'draft':
                            ProductModel::whereIn('id', $request->ids)->update(['status' => 'draft']);
                            $notification = 'Đã chuyển nháp sản phẩm thành công';
                            break;
                        case 'trash':
                            ProductModel::whereIn('id', $request->ids)->update(['status' => 'trash']);
                            $notification = 'Đã chuyển sản phẩm vô thùng rác thành công';
                            break;
                        case 'delete':
                            ProductModel::whereIn('id', $request->ids)->delete();
                            $notification = 'Đã xóa sản phẩm thành công';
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
