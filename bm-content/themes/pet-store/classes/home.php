<?php
    class PageHome
    {
        function __construct()
        {
            add_action('page_style_page-templates/home', [$this, 'style']);
            add_action('page_script_page-templates/home', [$this, 'script']);
            add_action('bm_content_page_home', [$this, 'content']);
            add_action('bm_ajax_load_more_favorite_product', [$this, 'loadMore']);
        }

        function style()
        {
            bm_enqueue_style('home', petstore_dist('css/pages/index.min.css'), true, ['preload' => true]);
        }

        function script()
        {
            bm_enqueue_script('home-js', petstore_dist('js/pages/index.min.js'), true, ['footer' => true]);
        }

        function content($id)
        {
            $data = petstore_page_data($id);

            get_template_part('template-parts/home/hero', $data);
            get_template_part('template-parts/home/policy', $data);

            if (petstore_has_shop()) {
                get_template_part('template-parts/home/category', $data);
                get_template_part('template-parts/home/favorite-product', ['products' => $this->products(1)]);
            }

            get_template_part('template-parts/common/related-blog', ['title' => __('theme::home.latest_articles')]);
        }

        function loadMore($request)
        {
            // Ngôn ngữ khách đang xem, để tên nút và đường dẫn đúng ngôn ngữ
            if ($lang = $request->input('lang')) {
                app()->setLocale($lang);
            }

            $page = max(1, (int) $request->input('page', 1));
            $products = $this->products($page);

            ob_start();
            foreach ($products as $product) {
                woocommerce_get_template('common/product-item', ['product' => $product]);
            }

            return response()->json([
                'html' => ob_get_clean(),
                'has_more' => $products->hasMorePages(),
                'page' => $page,
            ]);
        }

        private function products($page)
        {
            $perPage = max(1, (int) get_theme_option('home_products'));

            return \BmContent\Plugins\Woocommerce\Models\ProductModel::where('status', 'publish')->inLang(frontend_locale())
                ->with('variations')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'page', $page);
        }
    }

    new PageHome;
