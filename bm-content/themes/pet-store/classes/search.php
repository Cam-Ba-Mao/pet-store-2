<?php
    class PageSearch
    {
        function __construct()
        {
            add_action('search_style', [$this, 'style']);
            add_action('page_style_page-templates/search', [$this, 'style']);
            add_action('bm_content_page_search', [$this, 'content']);
            add_filter('form_search_args', [$this, 'formArgs']);
        }

        function style()
        {
            bm_enqueue_style('search', petstore_dist('css/pages/search.min.css'), true);
        }

        function content()
        {
            $keyword = trim((string) request('s'));
            $like = '%' . addcslashes($keyword, '%_\\') . '%';
            $products = collect();

            if (petstore_has_shop() && $keyword !== '') {
                $products = \BmContent\Plugins\Woocommerce\Models\ProductModel::where('status', 'publish')->inLang(frontend_locale())
                    ->where(fn ($q) => $q->where('title', 'LIKE', $like)->orWhere('sku', 'LIKE', $like))
                    ->with('variations')
                    ->orderByDesc('id')
                    ->limit(12)
                    ->get();
            }

            $posts = apply_filters(
                'posts_filter_by_lang',
                \BmAdmin\Modules\Post\Models\PostModel::query()->select('bm_posts.*')->where('bm_posts.status', 'publish'),
                ['lang' => frontend_locale()]
            )
                ->where(fn ($q) => $q->where('bm_posts.title', 'LIKE', $like)->orWhere('bm_posts.content', 'LIKE', $like))
                ->orderByDesc('bm_posts.created_at')
                ->paginate((int) get_option('posts_per_page') ?: 9)
                ->appends(request()->query());

            get_template_part('template-parts/search/content', compact('keyword', 'products', 'posts'));
        }

        function formArgs($args)
        {
            if ($url = petstore_page_url('search')) {
                $args['formAction'] = $url;
            }
            return $args;
        }
    }

    new PageSearch;
