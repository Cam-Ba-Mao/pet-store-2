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

        $postQuery = ProductModel::with(['categories', 'author', 'variations']);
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

        if ($request->filled('author')) {
            $postQuery->where('user_id', $request->author);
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
        $allProducts = ProductModel::orderBy('title')->get(['id', 'title']);
        $users = BmUser::all();
        $product = new ProductModel();
        $gallery = '';
        return view('woocommerce::create', compact('product', 'gallery', 'categories', 'folderUpload', 'attributes', 'allProducts', 'users'));
    }

    public function store(Request $request)
    {
        if ($error = $this->skuError($request)) {
            return back()->withInput()->with('error', $error);
        }

        $product = DB::transaction(fn () => $this->save(new ProductModel(), $request));

        return redirect(admin_url(TAXONOMY, 'edit', $product->id))->with('success', 'Đã tạo sản phẩm thành công.');
    }

    /**
     * Ghi sản phẩm và mọi dữ liệu đi kèm, dùng chung cho tạo mới và cập nhật
     */
    private function save(ProductModel $product, Request $request): ProductModel
    {
        $isNew       = !$product->exists;
        $type        = $request->input('type') === 'variable' ? 'variable' : 'simple';
        $manageStock = $request->has('manage_stock');

        $data = $request->only(['title', 'content', 'excerpt', 'thumbnail', 'status', 'stock_status']);
        $data['slug']           = generateUniqueSlug($request->slug ?: $request->title, ProductModel::class, $product->id);
        $data['type']           = $type;
        $data['price']          = format_price($request->price);
        $data['sale_price']     = format_price($request->sale_price);
        $data['manage_stock']   = $manageStock;
        $data['stock_quantity'] = $manageStock ? (int) $request->input('stock_quantity', 0) : 0;
        $data['user_id']        = $request->input('user_id') ?: ($product->user_id ?: session('user_id'));

        if ($request->filled('sku')) {
            $data['sku'] = trim($request->sku);
        }

        $product->fill($data)->save();

        // Không nhập SKU thì tạo tự động: SKU + ngày + id
        if (!$product->sku) {
            $product->update(['sku' => 'SKU' . now()->format('dmY') . $product->id]);
        }

        $this->saveVariations($product, $request);

        // Thuộc tính chung
        $product->attributeValues()->detach();
        foreach ((array) $request->input('attributes', []) as $attributeId => $valueIds) {
            foreach (array_filter((array) $valueIds) as $valueId) {
                $product->attributeValues()->attach($valueId, ['attribute_id' => $attributeId]);
            }
        }

        // Liên kết bản dịch
        do_action(($isNew ? 'store_' : 'update_') . TAXONOMY . '_language', $product, $request);

        $product->categories()->sync($request->input('cat_list', []));

        // Hình phụ
        if ($request->has('gallerys')) {
            ProductImageModel::where('product_id', $product->id)->delete();

            foreach (array_values((array) $request->input('gallery', [])) as $index => $img) {
                if (empty($img['value'])) continue;
                ProductImageModel::create([
                    'product_id' => $product->id,
                    'image_url'  => $img['value'],
                    'title'      => $img['title'] ?? '',
                    'sort_order' => $index,
                ]);
            }
        }

        update_product_meta($product->id, 'noindex', $request->has('noindex') ? '1' : '0');

        // Cho plugin khác lưu dữ liệu đi kèm sản phẩm
        do_action('save_product', $product->id, $product, $isNew);

        return $product;
    }

    /**
     * Thêm, sửa, xóa biến thể theo form
     */
    private function saveVariations(ProductModel $product, Request $request): void
    {
        $existing = $product->variations()->get()->keyBy('id');

        // Bỏ biến thể bị xóa trên form, hoặc tất cả khi chuyển sang sản phẩm đơn giản
        $deleted = $product->isVariable() ? $existing->only((array) $request->input('deleted_variations', [])) : $existing;
        foreach ($deleted as $variation) {
            $variation->variationValues()->delete();
            $variation->delete();
        }

        if (!$product->isVariable()) {
            return;
        }

        foreach ((array) $request->input('variations', []) as $input) {
            $manageStock = isset($input['manage_stock']);
            $attributes  = array_filter((array) ($input['attributes'] ?? []));

            $variation = $existing->get($input['id'] ?? 0) ?? new ProductVariationModel(['parent_product_id' => $product->id]);
            $variation->fill([
                'sku'            => trim($input['sku'] ?? '') ?: ($variation->sku ?: $this->variationSku($product, $attributes)),
                'price'          => format_price($input['price'] ?? 0),
                'sale_price'     => format_price($input['sale_price'] ?? 0),
                'manage_stock'   => $manageStock,
                'stock_quantity' => $manageStock ? (int) ($input['stock_quantity'] ?? 0) : 0,
                'stock_status'   => $input['stock_status'] ?? 'instock',
                'thumbnail'      => $input['thumbnail'] ?? null,
            ])->save();

            $variation->variationValues()->delete();
            foreach ($attributes as $attributeId => $valueId) {
                ProductVariationValueModel::create([
                    'variation_id'       => $variation->id,
                    'attribute_id'       => $attributeId,
                    'attribute_value_id' => $valueId,
                ]);
            }
        }
    }

    /**
     * SKU tự động của biến thể, ví dụ: SKU150720251-DO-S
     */
    private function variationSku(ProductModel $product, array $valueIds): string
    {
        $values = ProductAttributeValueModel::findMany($valueIds)->keyBy('id');
        $names  = array_map(fn ($id) => Str::upper(Str::slug($values->get($id)->value ?? '')), $valueIds);
        $sku    = implode('-', array_filter([$product->sku ?: 'SKU' . $product->id, ...array_values($names)]));

        return ProductVariationModel::where('sku', $sku)->exists() ? $sku . '-' . uniqid() : $sku;
    }

    /**
     * Lỗi SKU trùng trên form, kiểm tra trước khi ghi bất cứ thứ gì
     */
    private function skuError(Request $request, ?ProductModel $product = null): ?string
    {
        $sku = trim((string) $request->input('sku'));

        if ($sku !== '' && ProductModel::where('sku', $sku)->where('id', '!=', $product->id ?? 0)->exists()) {
            return 'SKU đã tồn tại: ' . $sku;
        }

        if ($request->input('type') !== 'variable') {
            return null;
        }

        $seen = [];
        foreach ((array) $request->input('variations', []) as $input) {
            $sku = trim($input['sku'] ?? '');
            if ($sku === '') continue;

            $exists = ProductVariationModel::where('sku', $sku)
                ->where('id', '!=', (int) ($input['id'] ?? 0))
                ->whereNotIn('id', (array) $request->input('deleted_variations', []))
                ->exists();

            if ($exists || isset($seen[Str::lower($sku)])) {
                return 'SKU đã tồn tại: ' . $sku;
            }
            $seen[Str::lower($sku)] = true;
        }

        return null;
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
                // ✅ Tạo biến thể
                $variation = ProductVariationModel::create([
                    'parent_product_id' => $product->id,
                    'sku' => $this->variationSku($product, $combination),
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
        $product = ProductModel::findOrFail($id);

        if ($error = $this->skuError($request, $product)) {
            return back()->withInput()->with('error', $error);
        }

        DB::transaction(fn () => $this->save($product, $request));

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

    protected function bulkAction($request)
    {
        if (!$request->filled('action')) {
            return null;
        }

        $list = redirect(admin_url(TAXONOMY));
        $ids  = $request->ids;

        if (!is_array($ids) || !$ids) {
            return $list->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
        }

        switch ($request->input('action')) {
            case 'publish':
                ProductModel::whereIn('id', $ids)->update(['status' => 'publish']);
                return $list->with('success', 'Đã xuất bản sản phẩm thành công');
            case 'restore':
            case 'draft':
                ProductModel::whereIn('id', $ids)->update(['status' => 'draft']);
                return $list->with('success', 'Đã chuyển nháp sản phẩm thành công');
            case 'trash':
                ProductModel::whereIn('id', $ids)->update(['status' => 'trash']);
                return $list->with('success', 'Đã chuyển sản phẩm vô thùng rác thành công');
            case 'delete':
                foreach (ProductModel::findMany($ids) as $product) {
                    $this->delete($product->id);
                }
                return $list->with('success', 'Đã xóa sản phẩm thành công');
        }

        return $list->with('error', 'Hành động không hợp lệ');
    }
}
