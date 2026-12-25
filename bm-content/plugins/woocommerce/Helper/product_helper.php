<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

/* format_price ======================================================= */
if(!function_exists('format_price'))
{
    function format_price($price=0)
    {
        return (int) str_replace([',', '.', ' '], '', (string) $price);
    }
}

if (!function_exists('get_category_tree_options')) {
    function get_category_tree_options($parentId = null, $prefix = '', &$result = []) {
        $items = \Illuminate\Support\Facades\DB::table('bm_product_categories')
            ->where('parent_id', $parentId)
            ->orderBy('title')
            ->get();

        foreach ($items as $item) {
            $result[] = [
                'id' => $item->id,
                'title' => $prefix . $item->title,
            ];
            // Đệ quy gọi con của category hiện tại
            get_category_tree_options($item->id, $prefix . '-- ', $result);
        }

        return $result;
    }
}

if (!function_exists('get_price_display_array')) {
    /**
     * HTML giá của sản phẩm, dạng mảng từ ProductModel::toArray() (kèm 'variations' nếu có biến thể)
     */
    function get_price_display_array(array $product): string
    {
        $money = fn ($value) => woocommerce_price($value);
        $final = fn ($item) => !empty($item['sale_price']) && $item['sale_price'] < $item['price']
            ? (int) $item['sale_price']
            : (int) ($item['price'] ?? 0);

        if ($product['type'] === 'variable') {
            // Khoảng giá của các biến thể còn hàng
            $prices = collect($product['variations'] ?? [])
                ->filter(fn ($v) => $v['manage_stock'] ? $v['stock_quantity'] > 0 : $v['stock_status'] === 'instock')
                ->map(fn ($v) => $final(!empty($v['price']) ? $v : $product))
                ->filter();

            if ($prices->isEmpty()) {
                return '<span class="price-new">' . __('woocommerce::global.Liên hệ') . '</span>';
            }

            [$min, $max] = [$prices->min(), $prices->max()];
            return '<span class="price-new">' . ($min === $max ? $money($min) : $money($min) . ' – ' . $money($max)) . '</span>';
        }

        $price = $final($product);

        if ($price <= 0) {
            return '<span class="price-new">' . __('woocommerce::global.Liên hệ') . '</span>';
        }

        $old = $price < (int) $product['price'] ? '<del class="price-old">' . $money($product['price']) . '</del> ' : '';
        return $old . '<span class="price-new">' . $money($price) . '</span>';
    }
}

if (!function_exists('woocommerce_price')) {
    /**
     * Số tiền hiện ở cửa hàng, ví dụ: 25.000đ
     */
    function woocommerce_price($amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . 'đ';
    }
}

if (!function_exists('woocommerce_sale_percent')) {
    /**
     * Phần trăm giảm giá. Sản phẩm có phân loại thì lấy mức giảm cao nhất, 0 là không giảm.
     */
    function woocommerce_sale_percent(\BmContent\Plugins\Woocommerce\Models\ProductModel $product): int
    {
        $items = $product->isVariable() ? $product->variations->reject->isOutOfStock() : collect([$product]);

        return (int) $items->map(fn ($item) => $item->price > 0 && $item->sale_price > 0 && $item->sale_price < $item->price
            ? round(100 - $item->sale_price / $item->price * 100)
            : 0)->max();
    }
}

if (!function_exists('get_max_purchase_quantity_array')) {
    function get_max_purchase_quantity_array(array $product): int
    {
        if (empty($product['manage_stock'])) {
            // Không quản lý tồn kho → không giới hạn
            return 999;
        }

        return max(1, (int) ($product['stock_quantity'] ?? 0));
    }
}

function get_order_status_label($status)
{
    return match ($status) {
        'pending' => 'Chờ xử lý',
        'processing' => 'Đang xử lý',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
        'failed' => 'Thanh toán lỗi',
        default => 'Không xác định',
    };
}

// Nằm trong hàm boot() của PluginServiceProvider hoặc file khởi tạo hook của Plugin Woocommerce
add_filter('get_permalink_model_class', function($class, $post_type) {
    if ($post_type === 'product') {
        return \BmContent\Plugins\Woocommerce\Models\ProductModel::class;
    }
    
    // Nếu sau này bạn có thêm loại post_type khác như 'product_category' nằm trong plugin này:
    if ($post_type === 'product_category') {
        return \BmContent\Plugins\Woocommerce\Models\ProductCategoryModel::class;
    }

    return $class;
}, 10, 2);