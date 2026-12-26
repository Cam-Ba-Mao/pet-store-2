<?php
    class PageProductCategory
    {
        function __construct()
        {
            $this->index();
        }
        
        function index()
        {
            add_action('archive_productcategory_style', [$this, "pageProductCategoryStyle"]);
            add_action('archive_productcategory_script', [$this, "pageProductCategoryScript"]);
            add_action('bm_content_product_category', [$this, "pageProductCategoryContent"]);
        }

        function pageProductCategoryStyle($id) {
            bm_enqueue_style('product-category', get_template_directory_uri() . '/html/dist/css/pages/category-product.min.css', true);
        }

        function pageProductCategoryScript($id) {
            bm_enqueue_script('product-item', get_template_directory_uri() . '/html/dist/js/common/product-item.min.js', true);
        }

        function pageProductCategoryContent($id)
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

            get_template_part('template-parts/category-product/content', [
                'products' => $products,
                'categories' => $categories,
                'activeCategory' => $activeCategory,
            ]);
        }
    }

    new PageProductCategory;