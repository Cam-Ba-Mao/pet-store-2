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

    // ✅ Lấy instance duy nhất
    public static function instance(): CartManagerService
    {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Lấy giỏ hàng (array items)
     */
    public function get()
    {
        if (BmAuth::check()) {
            return $this->getFromDatabase();
        }
        return session($this->sessionKey, []);
    }

    /**
     * Thêm sản phẩm
     */
    public function add($productId, $quantity = 1, $variationId = 0)
    {
        if (BmAuth::check()) {
            return $this->addToDatabase($productId, $quantity, $variationId);
        }

        $cart = $this->get();
        $key = $this->generateKey($productId, $variationId);

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $quantity;
        } else {
            $cart[$key] = [
                'product_id' => $productId,
                'variation_id' => $variationId,
                'quantity' => $quantity,
            ];
        }

        session()->put($this->sessionKey, $cart);
        return true;
    }

    /**
     * Xóa sản phẩm
     */
    public function remove($key)
    {
        [$productId, $variationId] = explode('_', $key);

        if (BmAuth::check()) {
            $query = DB::table('bm_cart_items')
                ->where('user_id', session()->get('user_id'))
                ->where('product_id', $productId);

            if ($variationId == 0) {
                $query->whereNull('variation_id');
            } else {
                $query->where('variation_id', $variationId);
            }

            $query->delete();
        } else {
            $cart = $this->get();
            unset($cart[$key]);
            session()->put($this->sessionKey, $cart);
        }
    }

    /**
     * Xóa toàn bộ giỏ hàng
     */
    public function clear()
    {
        if (BmAuth::check()) {
            DB::table('bm_cart_items')
                ->where('user_id', session()->get('user_id'))
                ->delete();
            return;
        } else {
            session()->forget($this->sessionKey);
        }
    }

    private function getFromDatabase()
    {
        $rows = DB::table('bm_cart_items')
            ->where('user_id', session()->get('user_id'))
            ->get();

        $items = [];
        foreach ($rows as $row) {
            $key = $this->generateKey($row->product_id, $row->variation_id ?? 0);
            $items[$key] = [
                'product_id'  => $row->product_id,
                'variation_id' => $row->variation_id ?? 0,
                'quantity'    => $row->quantity,
            ];
        }
        return $items;
    }

    private function addToDatabase($productId, $quantity = 1, $variationId = 0, $price = null)
    {
        // Đảm bảo ép kiểu dữ liệu về số nguyên để tránh lỗi câu lệnh SQL
        $productId   = (int) $productId;
        $quantity    = (int) $quantity;
        $variationId = (int) $variationId;
        
        // Lấy user_id từ session (hoặc dùng BmAuth::id() nếu có)
        $userId = session()->get('user_id');

        if (!$userId) {
            return false; // Phòng trường hợp check ẩn danh bị sót
        }

        // 1. Kiểm tra xem sản phẩm này (cùng biến thể) đã tồn tại trong DB của User chưa
        $item = DB::table('bm_cart_items')
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->where('variation_id', $variationId ?: null) // Lưu ý: xử lý số 0 thành null nếu DB lưu null
            ->first();

        if ($item) {
            // 2. NẾU ĐÃ CÓ: Lấy số lượng hiện tại trong DB cộng dồn với số lượng mới gửi lên
            $newQuantity = (int)$item->quantity + $quantity;

            DB::table('bm_cart_items')
                ->where('id', $item->id)
                ->update([
                    'quantity'   => $newQuantity,
                    'updated_at' => now(),
                ]);
        } else {
            // 3. NẾU CHƯA CÓ: Thêm mới hoàn toàn vào DB
            DB::table('bm_cart_items')->insert([
                'user_id'      => $userId,
                'product_id'   => $productId,
                'variation_id' => $variationId ?: null,
                'quantity'     => $quantity,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }

        return true;
    }

    public function generateKey($productId, $variationId)
    {
        return $productId . '_' . $variationId;
    }

    public function getDetailedItems()
    {
        $items = $this->get();
        $detailed = [];

        foreach ($items as $key => $item) {
            $product = ProductModel::with('variations')->find($item['product_id']);
            if (!$product) continue;

            $variationId = $item['variation_id'] ?? 0;
            $variation = null;
            $attributeSummary = '';

            if ($variationId) {
                $variation = ProductVariationModel::with('variationValues.attribute', 'variationValues.attributeValue')->find($variationId);

                // Lấy thông tin thuộc tính: Size: XL, Màu: Đỏ
                if ($variation && $variation->variationValues) {
                    $parts = [];
                    foreach ($variation->variationValues as $value) {
                        $label = $value->attribute->label ?? $value->attribute->name ?? '';
                        $val = $value->attributeValue->value ?? '';
                        $parts[] = "{$label}: {$val}";
                    }
                    $attributeSummary = implode(', ', $parts);
                }
            }

            $price = $variation && $variation->price ? $variation->price : $product->price;
            $salePrice = $variation && $variation->sale_price ? $variation->sale_price : $product->sale_price;
            $title = $variation && $variation->title ? $variation->title : $product->title;
            $thumbnail = $variation && $variation->thumbnail ? $variation->thumbnail : $product->thumbnail;
            $unitPrice = ($salePrice && $salePrice < $price) ? $salePrice : $price;

            $detailed[] = [
                'key'              => $key,
                'id'               => $product->id,
                'title'            => $title,
                'thumbnail'        => $thumbnail ?? 'no-thumbnail.png',
                'price'            => $price,
                'sale_price'       => $salePrice,
                'quantity'         => $item['quantity'],
                'total'            => $unitPrice * $item['quantity'],
                'variation_id'     => $variationId,
                'sku'              => $variation ? $variation->sku : $product->sku,
                'attribute_summary' => $attributeSummary,
            ];
        }

        return $detailed;
    }

    public function getCartSummary()
    {
        $items = $this->getDetailedItems();
        $totalQuantity = 0;
        $totalPrice = 0;

        foreach ($items as $item) {
            $totalQuantity += $item['quantity'];
            $totalPrice += $item['total']; // hoặc: $item['price'] * $item['quantity']
        }

        $discount = 0;
        $couponCode = session($this->couponSessionKey);
        if ($couponCode) {
            $coupon = CouponModel::where('code', $couponCode)->first();
            if ($coupon && $coupon->isValid($totalPrice)) {
                $discount = $coupon->calculateDiscount($totalPrice);
            }
        }

        return [
            'items' => $items,
            'total_quantity' => $totalQuantity,
            'total_price' => $totalPrice,
            'discount' => $discount,
            'final_total' => max(0, $totalPrice - $discount),
            'coupon_code' => $couponCode,
        ];
    }

    // Đặt lại flag đã sync (dùng khi user logout)
    public function resetSyncFlag()
    {
        session()->forget('cart_synced');
    }

    // Khi user login → sync session vào DB 
    public function syncSessionToDb()
    {
        // Nếu chưa login thì bỏ qua 
        if (!BmAuth::check()) {
            return;
        }
        // Nếu đã sync rồi thì không cần sync nữa 
        if (session()->has('cart_synced')) {
            return;
        }
        // Lấy giỏ hàng từ session 
        $sessionCart = session($this->sessionKey, []);
        $userId = session('user_id');
        if (empty($sessionCart)) {
            // Nếu session cart trống vẫn đánh dấu đã sync (tránh gọi lại thừa) 
            session()->put('cart_synced', true);
            return;
        }
        foreach ($sessionCart as $item) {
            $productId = (int) $item['product_id'];
            $variationId = (int) ($item['variation_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 1);
            if ($productId <= 0 || $quantity <= 0) continue;
           
            // Kiểm tra xem đã có sản phẩm trong DB chưa
            $exist = \DB::table('bm_cart_items')
                ->where('user_id', $userId)
                ->where('product_id', $productId)
                ->where('variation_id', $variationId ?: null)
                ->first();

            if ($exist) {
                // Nếu có rồi thì cộng dồn quantity
                \DB::table('bm_cart_items')
                    ->where('id', $exist->id)
                    ->update([
                        'quantity'   => $exist->quantity + $quantity,
                        'updated_at' => now(),
                    ]);
            } else {
                // Nếu chưa có thì insert mới
                \DB::table('bm_cart_items')->insert([
                    'user_id'      => $userId,
                    'product_id'   => $productId,
                    'variation_id' => $variationId ?: null,
                    'quantity'     => $quantity,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }
        // Xoá session cart vì đã sync 
        session()->forget($this->sessionKey);
        // Đặt flag để không sync lại nữa 
        session()->put('cart_synced', true);
    }

    public function applyCoupon($code)
    {
        $coupon = CouponModel::where('code', $code)->first();
        $summary = $this->getCartSummary();

        if (!$coupon) {
            return ['success' => false, 'message' => 'Mã giảm giá không tồn tại.'];
        }

        // Check ngày bắt đầu/kết thúc
        $today = now();
        if ($coupon->start_at > $today) {
            return ['success' => false, 'message' => 'Mã giảm giá chưa bắt đầu.'];
        }

        if ($coupon->end_at < $today) {
            return ['success' => false, 'message' => 'Mã giảm giá đã hết hạn.'];
        }

        // Check giá trị đơn hàng tối thiểu
        if ($summary['total_price'] < $coupon->min_order_amount) {
            return ['success' => false, 'message' => 'Đơn hàng của bạn chưa đủ ' . number_format($coupon->min_order_amount) . 'đ để sử dụng mã này.'];
        }

        // Check số lượt còn lại
        if ($coupon->max_usage <= 0) {
            return ['success' => false, 'message' => 'Mã giảm giá này đã được sử dụng hết.'];
        }

        // Trừ số lần dùng (giả sử dùng ngay khi apply — nếu muốn trừ sau khi đặt hàng thành công thì xử lý ở chỗ khác) nếu để test thì tắt tạm
        // $coupon->decrement('max_usage');

        // Nếu hợp lệ
        session()->put($this->couponSessionKey, $code);

        return [
            'success' => true,
            'message' => 'Mã ưu đãi "' . $code . '" đã được áp dụng cho giỏ hàng của bạn.'
        ];
    }

    public function removeCoupon()
    {
        session()->forget($this->couponSessionKey);
    }
}
