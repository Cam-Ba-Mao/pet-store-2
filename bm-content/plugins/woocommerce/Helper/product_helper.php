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
        $price = str_replace(",", "", $price);
        $price = str_replace(".", "", $price);
        $price = str_replace(" ", "", $price);
        $price = (int) $price;
        return $price;
    }
}

// str_price =======================================================
if (! function_exists('str_price')) {
    /**
     * Hiển thị giá tiền với đơn vị trong thẻ <sup>
     *
     * @param float|int $num
     * @param string $unit
     * @return string
     */
    function str_price($num = 0, $unit = 'đ')
    {
        $return = '';
        if ($num && $unit) {
            $return = sprintf('%s<sup>%s</sup>', str_number($num), $unit);
        }
        return $return;
    }
}

if (!function_exists('discount_two_number')) {
    /**
     * Tính phần trăm giảm giá giữa hai số.
     *
     * @param float|int $num_one  Giá gốc (giá ban đầu, chưa giảm)
     * @param float|int $num_two  Giá đã giảm (giá sau khi giảm)
     *
     * @return int Phần trăm giảm giá đã làm tròn (VD: 25)
     */
    function discount_two_number($num_one = 0, $num_two = 0)
    {
        $discount = 0;

        if ($num_one && $num_two) {
            $discount = ($num_one - $num_two) / $num_one * 100;
            $discount = round($discount);
        }

        return $discount;
    }
}

if (!function_exists('get_product_categories')) {
    function get_product_categories() {
        return \Illuminate\Support\Facades\DB::table('bm_product_categories')
            ->get();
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
    function get_price_display_array(array $product): string
    {
        // Nếu là sản phẩm có biến thể
        if ($product['type'] === 'variable' && !empty($product['variations'])) {
            $variations = collect($product['variations'])->filter(function ($v) {
                // Ưu tiên biến thể còn hàng
                return $v['stock_status'] === 'instock';
            });

            // Lấy các giá sale hợp lệ
            $salePrices = $variations->filter(function ($v) {
                return !empty($v['sale_price']) && $v['sale_price'] < $v['price'];
            })->pluck('sale_price')->filter();

            if ($salePrices->count()) {
                $minSale = $salePrices->min();
                $maxSale = $salePrices->max();

                return sprintf(
                    '<span class="price-new">%s%s<span class="woocommerce-Price-currencySymbol">đ</span></span>',
                    number_format($minSale, 0, ',', '.'),
                    $minSale != $maxSale ? ' – ' . number_format($maxSale, 0, ',', '.') : ''
                );
            }

            // Nếu không có giá sale → lấy giá gốc
            $regularPrices = $variations->pluck('price')->filter();
            if ($regularPrices->count()) {
                $min = $regularPrices->min();
                $max = $regularPrices->max();

                return sprintf(
                    '<span class="price-new">%s%s<span class="woocommerce-Price-currencySymbol">đ</span></span>',
                    number_format($min, 0, ',', '.'),
                    $min != $max ? ' – ' . number_format($max, 0, ',', '.') : ''
                );
            }

            return '<span class="price-new">Liên hệ</span>';
        }

        // Nếu là sản phẩm đơn giản
        $price = $product['price'] ?? 0;
        $sale = $product['sale_price'] ?? null;

        if (!empty($sale) && $sale < $price) {
            return sprintf(
                '<del class="price-old">%s<span class="woocommerce-Price-currencySymbol">đ</span></del>
                <span class="price-new">%s<span class="woocommerce-Price-currencySymbol">đ</span></span>',
                number_format($price, 0, ',', '.'),
                number_format($sale, 0, ',', '.')
            );
        } elseif ($price > 0) {
            return sprintf(
                '<span class="price-new">%s<span class="woocommerce-Price-currencySymbol">đ</span></span>',
                number_format($price, 0, ',', '.')
            );
        }

        return '<span class="price-new">Liên hệ</span>';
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