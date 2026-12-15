<?php
namespace BmContent\Plugins\Woocommerce\Client\Pages;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class Archive
{
    public static function init()
    {
        add_action('bm_content_product_category', [self::class, 'contentCategory']);
        bm_enqueue_style('category-product-section',  plugin_url('woocommerce/html/dist/css/pages/category-product-sections.min.css'), true);
        bm_enqueue_style('category-product',  plugin_url('woocommerce/html/dist/css/pages/category-product.min.css'), true);
        bm_enqueue_script('category-product-section', plugin_url('woocommerce/html/dist/js/pages/category-product-sections.min.js'), true);
    }

    /**
     * Post Archive
     * @param $id
     */
    public static function contentCategory($id)
    {
        $perPage = get_option('product_per_page');
        // ✅ Lấy danh mục có ít nhất 1 sản phẩm
        $categories = \BmContent\Plugins\Woocommerce\Models\ProductCategoryModel::withCount('products')
            ->having('products_count', '>', 0)
            ->get();
        $category = \BmContent\Plugins\Woocommerce\Models\ProductCategoryModel::find($id);         
        // Query sản phẩm mặc định
        $productsQuery = \BmContent\Plugins\Woocommerce\Models\ProductModel::where('status', 'publish')->with('categories');
        $activeCategory = null;

        if (is_product_category()) {
            $category = get_queried_object();
            if ($category) {
                $activeCategory = $category;
                // Lọc sản phẩm theo danh mục
                $productsQuery->whereHas('categories', function ($query) use ($category) {
                    $query->where('id', $category->id);
                });
            }
        }
        
        $products = $productsQuery->paginate($perPage);

        woocommerce_get_template('category/content', [
            'products' => $products,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
        ]);      
    }
}