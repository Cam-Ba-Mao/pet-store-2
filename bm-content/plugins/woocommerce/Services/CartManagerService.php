<?php
namespace BmContent\Plugins\Woocommerce\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use BmContent\Plugins\Woocommerce\Models\ProductModel;
use BmContent\Plugins\Woocommerce\Models\ProductVariationModel;
use BmContent\Plugins\Woocommerce\Models\CouponModel;
use BmAdmin\Core\Services\BmAuth;

class CartManagerService
{
    protected $sessionKey = 'cart_items';
    protected $couponSessionKey = 'cart_coupon';
    protected static $instance = null;

    // Tránh new từ bên ngoài
    private function __construct() {}

    public static function instance(): CartManagerService
    {
        return self::$instance ??= new self();
    }

    /**
     * Lấy giỏ hàng: [key => ['product_id', 'variation_id', 'quantity']]
     * Đã đăng nhập thì lưu trong DB, khách thì lưu trong session.
     */
    public function get()
    {
        if (!BmAuth::check()) {
            return session($this->sessionKey, []);
        }

        $items = [];
        foreach (DB::table('bm_cart_items')->where('user_id', session('user_id'))->get() as $row) {
            $items[$this->generateKey($row->product_id, $row->variation_id ?? 0)] = [
                'product_id'   => $row->product_id,
                'variation_id' => $row->variation_id ?? 0,
                'quantity'     => $row->quantity,
            ];
        }
        return $items;
    }

    /**
     * Thêm sản phẩm, trả về ['success' => bool, 'message' => string]
     */
    public function add($productId, $quantity = 1, $variationId = 0)
    {
        $productId   = (int) $productId;
        $variationId = (int) $variationId;
        $inCart      = $this->get()[$this->generateKey($productId, $variationId)]['quantity'] ?? 0;

        if ((int) $quantity < 1) {
            return ['success' => false, 'message' => 'Số lượng không hợp lệ.'];
        }

        return $this->setQuantity($productId, $variationId, $inCart + (int) $quantity, 'Đã thêm vào giỏ hàng');
    }

    /**
     * Đổi số lượng của sản phẩm đang có trong giỏ
     */
    public function update($key, $quantity)
    {
        $item = $this->get()[$key] ?? null;

        if (!$item) {
            return ['success' => false, 'message' => 'Không tìm thấy sản phẩm trong giỏ'];
        }
        if ((int) $quantity < 1) {
            return ['success' => false, 'message' => 'Số lượng không hợp lệ.'];
        }

        return $this->setQuantity((int) $item['product_id'], (int) $item['variation_id'], (int) $quantity, 'Cập nhật thành công');
    }

    private function setQuantity(int $productId, int $variationId, int $quantity, string $message): array
    {
        $error = $this->purchaseError(
            ProductModel::find($productId),
            $variationId,
            $variationId ? ProductVariationModel::find($variationId) : null,
            $quantity
        );

        if ($error) {
            return ['success' => false, 'message' => $error];
        }

        $this->save($productId, $variationId, $quantity);
        return ['success' => true, 'message' => $message];
    }

    /**
     * Ghi số lượng vào DB (đã đăng nhập) hoặc session (khách)
     */
    private function save(int $productId, int $variationId, int $quantity): void
    {
        if (!BmAuth::check()) {
            $cart = $this->get();
            $cart[$this->generateKey($productId, $variationId)] = [
                'product_id'   => $productId,
                'variation_id' => $variationId,
                'quantity'     => $quantity,
            ];
            session()->put($this->sessionKey, $cart);
            return;
        }

        $query = $this->itemQuery($productId, $variationId);

        if ((clone $query)->exists()) {
            $query->update(['quantity' => $quantity, 'updated_at' => now()]);
            return;
        }

        DB::table('bm_cart_items')->insert([
            'user_id'      => session('user_id'),
            'product_id'   => $productId,
            'variation_id' => $variationId ?: null,
            'quantity'     => $quantity,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }

    private function itemQuery($productId, $variationId)
    {
        return DB::table('bm_cart_items')
            ->where('user_id', session('user_id'))
            ->where('product_id', (int) $productId)
            ->where(function ($q) use ($variationId) {
                $q->where('variation_id', (int) $variationId);
                if (!$variationId) {
                    $q->orWhereNull('variation_id');
                }
            });
    }

    /**
     * Lý do không mua được sản phẩm với số lượng này, null nếu mua được
     */
    public function purchaseError(?ProductModel $product, int $variationId, ?ProductVariationModel $variation, int $quantity): ?string
    {
        if (!$product || $product->status !== 'publish') {
            return 'Sản phẩm không còn bán.';
        }

        if ($product->isVariable() && !$variationId) {
            return 'Vui lòng chọn phân loại của sản phẩm "' . $product->title . '".';
        }

        if ($variationId && (!$product->isVariable() || !$variation || $variation->parent_product_id != $product->id)) {
            return 'Phân loại đã chọn không còn bán.';
        }

        $stock = $variation ?: $product;

        if (!$stock->isInStockByRule()) {
            return 'Sản phẩm "' . $product->title . '" đã hết hàng.';
        }

        if ($stock->manage_stock && $stock->stock_quantity < $quantity) {
            return 'Sản phẩm "' . $product->title . '" chỉ còn ' . $stock->stock_quantity . ' trong kho.';
        }

        [$price, $salePrice] = $this->prices($product, $variation);
        if ($this->unitPrice($price, $salePrice) <= 0) {
            return 'Sản phẩm "' . $product->title . '" chưa có giá, vui lòng liên hệ cửa hàng.';
        }

        return null;
    }

    /**
     * [giá gốc, giá khuyến mãi]. Biến thể có giá riêng thì dùng khuyến mãi của chính nó.
     */
    private function prices(ProductModel $product, ?ProductVariationModel $variation): array
    {
        $source = $variation && $variation->price ? $variation : $product;
        return [(int) $source->price, (int) $source->sale_price];
    }

    private function unitPrice(int $price, int $salePrice): int
    {
        return $salePrice > 0 && $salePrice < $price ? $salePrice : $price;
    }

    /**
     * Xóa sản phẩm
     */
    public function remove($key)
    {
        [$productId, $variationId] = array_pad(explode('_', $key), 2, 0);

        if (BmAuth::check()) {
            $this->itemQuery($productId, $variationId)->delete();
            return;
        }

        $cart = $this->get();
        unset($cart[$key]);
        session()->put($this->sessionKey, $cart);
    }

    /**
     * Xóa toàn bộ giỏ hàng
     */
    public function clear()
    {
        if (BmAuth::check()) {
            DB::table('bm_cart_items')->where('user_id', session('user_id'))->delete();
            return;
        }
        session()->forget($this->sessionKey);
    }

    public function generateKey($productId, $variationId)
    {
        return $productId . '_' . $variationId;
    }

    /**
     * Sản phẩm trong giỏ kèm giá, ảnh, phân loại.
     * 'error' khác null nghĩa là chưa đặt được (hết hàng, vượt tồn kho, chưa có giá).
     */
    public function getDetailedItems()
    {
        $items = $this->get();
        if (!$items) {
            return [];
        }

        $products   = ProductModel::findMany(array_column($items, 'product_id'))->keyBy('id');
        $variations = ProductVariationModel::with('variationValues')
            ->findMany(array_filter(array_column($items, 'variation_id')))
            ->keyBy('id');

        $detailed = [];

        foreach ($items as $key => $item) {
            $variationId = (int) ($item['variation_id'] ?? 0);
            $product     = $products->get($item['product_id']);
            $variation   = $variations->get($variationId);

            // Sản phẩm / phân loại đã gỡ khỏi cửa hàng thì không hiện nữa
            if (!$product || $product->status !== 'publish'
                || $product->isVariable() !== (bool) $variationId
                || ($variationId && $variation?->parent_product_id != $product->id)) {
                continue;
            }

            // Ví dụ: Size: XL, Màu: Đỏ
            $attributes = $variation ? $variation->variationValues->map(fn ($value) =>
                ($value->attribute->label ?? '') . ': ' . ($value->attributeValue->value ?? '')
            )->implode(', ') : '';

            [$price, $salePrice] = $this->prices($product, $variation);
            $unitPrice = $this->unitPrice($price, $salePrice);
            $quantity  = (int) $item['quantity'];
            $stock     = $variation ?: $product;

            $detailed[] = [
                'key'               => $key,
                'id'                => $product->id,
                'title'             => $product->title,
                'thumbnail'         => ($variation?->thumbnail ?: $product->thumbnail) ?: 'no-thumbnail.png',
                'price'             => $price,
                'sale_price'        => $salePrice,
                'unit_price'        => $unitPrice,
                'quantity'          => $quantity,
                'max_quantity'      => $stock->manage_stock ? max(1, (int) $stock->stock_quantity) : 999,
                'total'             => $unitPrice * $quantity,
                'variation_id'      => $variationId,
                'sku'               => $stock->sku,
                'attribute_summary' => $attributes,
                'error'             => $this->purchaseError($product, $variationId, $variation, $quantity),
            ];
        }

        return $detailed;
    }

    public function getCartSummary()
    {
        $items      = $this->getDetailedItems();
        $totalPrice = array_sum(array_column($items, 'total'));
        $coupon     = $this->coupon();
        $discount   = $coupon && !$coupon->error($totalPrice) ? $coupon->calculateDiscount($totalPrice) : 0;
        $shipping   = $items ? $this->shippingFee() : 0;

        return [
            'items'          => $items,
            'total_quantity' => array_sum(array_column($items, 'quantity')),
            'total_price'    => $totalPrice,
            'discount'       => $discount,
            'shipping_fee'   => $shipping,
            'final_total'    => max(0, $totalPrice - $discount) + $shipping,
            'coupon_code'    => $discount > 0 ? $coupon->code : null,
        ];
    }

    /**
     * Phí giao hàng, đặt trong Sản phẩm → Cài đặt
     */
    public function shippingFee(): int
    {
        return max(0, (int) get_option('shipping_fee', 25000));
    }

    // Đặt lại flag đã sync (dùng khi user logout)
    public function resetSyncFlag()
    {
        session()->forget('cart_synced');
    }

    // Khi user login → gộp giỏ hàng trong session vào DB
    public function syncSessionToDb()
    {
        if (!BmAuth::check() || session()->has('cart_synced')) {
            return;
        }

        $saved = $this->get();

        foreach (session($this->sessionKey, []) as $item) {
            $productId   = (int) $item['product_id'];
            $variationId = (int) ($item['variation_id'] ?? 0);
            $quantity    = (int) ($item['quantity'] ?? 1);
            if ($productId <= 0 || $quantity <= 0) continue;

            $inCart = $saved[$this->generateKey($productId, $variationId)]['quantity'] ?? 0;
            $this->save($productId, $variationId, $inCart + $quantity);
        }

        session()->forget($this->sessionKey);
        session()->put('cart_synced', true);
    }

    /**
     * Mã giảm giá đang áp cho giỏ hàng
     */
    public function coupon(): ?CouponModel
    {
        $code = session($this->couponSessionKey);
        return $code ? CouponModel::where('code', $code)->first() : null;
    }

    public function applyCoupon($code)
    {
        $code   = trim((string) $code);
        $coupon = $code !== '' ? CouponModel::where('code', $code)->first() : null;

        if (!$coupon) {
            return ['success' => false, 'message' => 'Mã giảm giá không tồn tại.'];
        }

        // Lượt dùng chỉ bị trừ khi đặt hàng thành công (OrderService)
        if ($error = $coupon->error($this->getCartSummary()['total_price'])) {
            return ['success' => false, 'message' => $error];
        }

        session()->put($this->couponSessionKey, $coupon->code);

        return [
            'success' => true,
            'message' => 'Mã ưu đãi "' . $coupon->code . '" đã được áp dụng cho giỏ hàng của bạn.'
        ];
    }

    public function removeCoupon()
    {
        session()->forget($this->couponSessionKey);
    }
}
