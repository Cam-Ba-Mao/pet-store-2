<?php
namespace BmContent\Plugins\Woocommerce\Client\Pages;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\Woocommerce\Models\ProductModel;

class Single
{
    public static function init()
    {
        add_action('bm_content_product_single', [self::class, 'contentProduct'], 10, 1);
        add_action('bm_enqueue_scripts', [self::class, 'enqueueAssets']);
    }

    public static function enqueueAssets()
    {
        if (is_singular('product')) {
            bm_enqueue_style('product-detail', plugin_url('woocommerce/html/dist/css/pages/product-detail.min.css'), true);
            bm_enqueue_script('product-detail', plugin_url('woocommerce/html/dist/js/pages/product-detail.min.js'), true);
        }
    }

    /**
     * Nội dung trang chi tiết sản phẩm
     */
    public static function contentProduct($id)
    {
        $model = ProductModel::with(['categories', 'images', 'attributeValues.attribute', 'variations.variationValues.attribute'])->find($id);

        if (!$model) {
            echo '<p>' . __('woocommerce::global.Không tìm thấy sản phẩm') . '</p>';
            return;
        }

        $product = $model->toArray();
        $product['in_stock'] = !$model->isOutOfStock();
        $product['has_price'] = $model->isVariable() || (int) $model->price > 0;

        // Ảnh đại diện đứng đầu, ảnh của phân loại đứng sau bộ ảnh
        $images = collect($product['images'])->keyBy('image_url');
        if ($product['thumbnail'] && !$images->has($product['thumbnail'])) {
            $images->prepend(['image_url' => $product['thumbnail']], $product['thumbnail']);
        }
        foreach ($product['variations'] as $variation) {
            if ($variation['thumbnail'] && !$images->has($variation['thumbnail'])) {
                $images->put($variation['thumbnail'], ['image_url' => $variation['thumbnail']]);
            }
        }
        $product['images'] = $images->values()->all();
        $imageIndex = $images->keys()->flip();

        // Phân loại: [nhãn => giá trị] cho từng biến thể, và các lựa chọn của từng nhãn
        $variations = [];
        $options = [];
        foreach ($model->variations as $variation) {
            $attributes = [];
            foreach ($variation->variationValues as $value) {
                if ($value->attribute && $value->attributeValue) {
                    $attributes[$value->attribute->label] = $value->attributeValue->value;
                    $options[$value->attribute->label][$value->attributeValue->value] = $value->attributeValue->value;
                }
            }

            $row = $variation->only(['id', 'sku', 'manage_stock', 'stock_quantity', 'stock_status']);
            $price = $variation->price ? $variation : $model; // phân loại chưa có giá thì dùng giá chung
            $variations[] = $row + [
                'in_stock'   => !$variation->isOutOfStock(),
                'max'        => get_max_purchase_quantity_array($row),
                'price_html' => get_price_display_array(['type' => 'simple', 'price' => $price->price, 'sale_price' => $price->sale_price]),
                'image'      => $variation->thumbnail ? $imageIndex[$variation->thumbnail] : null,
                'attributes' => $attributes,
            ];
        }
        $product['variations_data'] = $variations;
        $product['grouped_variations'] = array_map('array_values', $options);
        // Chọn sẵn phân loại đầu tiên còn hàng
        $product['default_attributes'] = (collect($variations)->firstWhere('in_stock', true) ?? $variations[0] ?? [])['attributes'] ?? [];

        // Thông số của sản phẩm
        $product['grouped_attributes'] = [];
        foreach ($product['attribute_values'] as $value) {
            $product['grouped_attributes'][$value['attribute']['label'] ?? $value['attribute']['name']][] = $value['value'];
        }

        $left = (int) $product['stock_quantity'];
        $product['stock_note'] = !$variations && $product['manage_stock'] && $left > 0 && $left <= 5
            ? __('woocommerce::global.Chỉ còn :count sản phẩm', ['count' => $left])
            : '';

        woocommerce_get_template('single/summary', $product);
        woocommerce_get_template('single/overview', $product);
        woocommerce_get_template('single/related', ['products' => self::related($model)]);
    }

    /**
     * Sản phẩm cùng danh mục
     */
    private static function related(ProductModel $product)
    {
        return ProductModel::where('status', 'publish')
            ->where('id', '!=', $product->id)
            ->inLang(frontend_locale())
            ->whereHas('categories', fn ($q) => $q->whereIn('category_id', $product->categories->pluck('id')))
            ->with('variations')
            ->orderByDesc('id')
            ->limit((int) get_option('n_related') ?: 10)
            ->get();
    }
}
