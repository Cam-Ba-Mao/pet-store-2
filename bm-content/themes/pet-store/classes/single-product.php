<?php
    class PageSingleProduct
    {
        function __construct()
        {
            $this->index();
        }
        
        function index()
        {
            add_action('product_style', [$this, "productStyle"]);
            add_action('product_script', [$this, "productScript"]);
            add_action('bm_content_product_single', [$this, "productContent"], 10, 1);
        }

        function productStyle($id) {
            bm_enqueue_style('product', get_template_directory_uri() . '/html/dist/css/pages/product-detail.min.css', true);
        }

        function productScript($id) {
            bm_enqueue_script('product-item', get_template_directory_uri() . '/html/dist/js/common/product-item.min.js', true);
            bm_enqueue_script('related-products', get_template_directory_uri() . '/html/dist/js/common/related-products.min.js', true);
            bm_enqueue_script('product-detail', get_template_directory_uri() . '/html/dist/js/pages/product-detail.min.js', true);
        }

        function productContent($id)
        {
            $product = \BmContent\Plugins\Woocommerce\Models\ProductModel::with([
                'categories',
                'images',
                'attributeValues.attribute',
                'variations.variationValues.attribute' // <- thêm dòng này
            ])->where('id', $id)->first();

            if (!$product) {
                echo "<p>Không tìm thấy sản phẩm</p>";
                return;
            }

            $product = $product->toArray();
            // dd($product);

            // Đưa thumbnail vào đầu mảng images (nếu chưa có trong gallery)
            $hasThumbnailInImages = collect($product['images'])->contains(function ($img) use ($product) {
                return $img['image_url'] === $product['thumbnail'];
            });

            if (!$hasThumbnailInImages && !empty($product['thumbnail'])) {
                array_unshift($product['images'], [
                    'id' => 0,
                    'product_id' => $product['id'],
                    'image_url' => $product['thumbnail'],
                    'title' => $product['title'],
                    'sort_order' => -1
                ]);
            }
            // Biến thể
            $variations = [];
            if (!empty($product['variations'])) {
                foreach ($product['variations'] as $variation) {
                    $variationAttributes = [];

                    foreach ($variation['variation_values'] as $value) {
                        if (
                            isset($value['attribute']['label']) &&
                            isset($value['attribute_value']['value'])
                        ) {
                            $variationAttributes[$value['attribute']['label']] = $value['attribute_value']['value'];
                        }
                    }

                    // Kiểm tra tồn kho theo logic đúng
                    $inStock = false;
                    if (!empty($variation['manage_stock'])) {
                        // Quản lý tồn kho → theo số lượng
                        $inStock = isset($variation['stock_quantity']) && $variation['stock_quantity'] > 0;
                    } else {
                        // Không quản lý → theo trạng thái
                        $inStock = $variation['stock_status'] === 'instock';
                    }

                    $variations[] = [
                        'id'           => $variation['id'],
                        'sku'          => $variation['sku'] ?? '',
                        'price'        => $variation['price'] ?? 0,
                        'sale_price'   => $variation['sale_price'] ?? null,
                        'stock_status' => $variation['stock_status'],
                        'stock_quantity' => $variation['stock_quantity'] ?? 0,
                        'manage_stock' => $variation['manage_stock'] ?? 0,
                        'in_stock'     => $inStock,
                        'attributes'   => $variationAttributes,
                    ];
                }
            }

            $product['variations_data'] = $variations;
           
            $groupedVariationOptions = [];

            if (!empty($product['variations_data'])) {
                foreach ($product['variations_data'] as $variation) {
                    foreach ($variation['attributes'] as $label => $value) {
                        $groupedVariationOptions[$label][] = $value;
                    }
                }

                // Loại bỏ trùng lặp
                foreach ($groupedVariationOptions as $label => $values) {
                    $groupedVariationOptions[$label] = array_unique($values);
                }
            }
            $product['grouped_variations'] = $groupedVariationOptions;
            //  dd($groupedVariationOptions);

            // Group thuộc tính
            $groupedAttributes = [];
            foreach ($product['attribute_values'] as $value) {
                $label = $value['attribute']['label'] ?? $value['attribute']['name'];
                $groupedAttributes[$label][] = $value['value'];
            }

            $product['grouped_attributes'] = $groupedAttributes;

            get_template_part('template-parts/product-single/summary', $product);
            get_template_part('template-parts/product-single/overview', $product);
            get_template_part('template-parts/product-single/related', $product);
        }
    }
    new PageSingleProduct;