<?php
    class PageHome
    {
        function __construct()
        {
            $this->index();
        }
        
        function index()
        {
            add_filter('page_head_page-templates/home', [$this, "pageHomeHead"]);
            add_action('page_style_page-templates/home', [$this, "pageHomeStyle"]);
            add_action('page_script_page-templates/home', [$this, "pageHomeScript"]);
            add_action('bm_content_page_home', [$this, "pageHomeContent"]);
            add_action("bm_ajax_load_more_favorite_product", [$this, "loadMoreFavoriteProduct"]);
        }

        public function pageHomeHead($heads)
        {
            ob_start();
            bm_preload_font(get_template_directory_uri() . '/html/dist/fonts/Manrope-Regular.woff2', 'font/woff2');
            $preload = ob_get_clean();

            return $heads . $preload;
        }

        public function loadMoreFavoriteProduct(\Illuminate\Http\Request $request)
        {
            // Xem thêm phải đúng ngôn ngữ khách đang xem
            if ($lang = $request->input('lang')) {
                app()->setLocale($lang);
            }

            $page = $request->input('page', 1);

            $query = \BmContent\Plugins\Woocommerce\Models\ProductModel::where('status', 'publish')
                ->inLang(frontend_locale())
                ->orderBy('id', 'desc');

            $basePath = home_url();
            $perPage = 4;
            $products = paginate($query, $perPage, $basePath, $page);

            $html = '';
            foreach ($products as $product) {
                ob_start();
                get_template_part('template-parts/common/product-item', ['product' => $product]);
                $html .= ob_get_clean();
            }

            return response()->json([
                'message' => 'Đã load sản phẩm',
                'html' => $html,
                'has_more' => $products->hasMorePages(),
                'page' => $page,
            ]);
        }

        function pageHomeStyle($id) {
            bm_enqueue_style('home-sections', get_template_directory_uri() . '/html/dist/css/pages/index-sections.min.css', true);
            bm_enqueue_style('home', get_template_directory_uri() . '/html/dist/css/pages/index.min.css', true, [
                'preload' => true
            ]);
        }

        function pageHomeScript($id) {
            bm_enqueue_script('home-sections', get_template_directory_uri() . '/html/dist/js/pages/index-sections.min.js', true, [
                'footer' => true
            ]);
            bm_enqueue_script('home-js', get_template_directory_uri() . '/html/dist/js/pages/index.min.js', true, [
                'footer' => true
            ]);
        }

        function pageHomeContent($id)
        {
            // dd(is_front_page());
            $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();
            if (empty($data)) {
                $data = [];
            }

            $dataACF = get_fields($id);
            if (empty($dataACF)) {
                $dataACF = [];
            }

            $data = array_merge($data, $dataACF);
            $limit = 4;

            // Lấy sản phẩm hiển thị ban đầu
            $data['favorite_products'] = \BmContent\Plugins\Woocommerce\Models\ProductModel::where('status', 'publish')
                ->inLang(frontend_locale())
                ->orderBy('id', 'desc')
                ->limit($limit)
                ->get();

            // Đếm tổng số sản phẩm
            $totalProducts = \BmContent\Plugins\Woocommerce\Models\ProductModel::where('status', 'publish')->inLang(frontend_locale())->count();

            // Gửi thêm biến này vào view
            $data['has_more_favorite_products'] = $totalProducts > $limit;          
            // dd($data);
            get_template_part('template-parts/home/hero', $data);
            get_template_part('template-parts/home/category', $data);
            get_template_part('template-parts/home/favorite-product', $data);
            get_template_part('template-parts/common/related-blog');
            get_template_part('template-parts/home/policy', $data);
        }
    }

    new PageHome;