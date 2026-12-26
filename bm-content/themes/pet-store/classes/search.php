<?php
    class PageSearch
    {
        function __construct()
        {
            $this->index();
        }
        
        function index()
        {
            // add_action('page_style_page-templates/search', [$this, "pageSearchStyle"]);
            // add_action('page_style_page-templates/search', [$this, "pageSearchScript"]);
            add_action('search_style', [$this, "pageSearchStyle"]);
            // add_action('search_script', [$this, "pageSearchScript"]);
            add_action('bm_content_page_search', [$this, "contentPageSearch"]);
            add_filter('form_search_args', [$this, "customFormSearchArgs"]);
        }

        function pageSearchStyle() {
            bm_enqueue_style('search', get_template_directory_uri() . '/html/dist/css/pages/search.min.css', true);
            bm_enqueue_style('blog', get_template_directory_uri() . '/html/dist/css/pages/blog.min.css', true);
        }

        function pageSearchScript() {
            bm_enqueue_script('search-js', get_template_directory_uri() . '/html/dist/js/pages/search.min.js', true);
        }

        function contentPageSearch($id=null)
        {
            // $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id);
            // $fields = @unserialize($data['fields']) ?: [];
            // $posts = \BmAdmin\Modules\Post\Models\PostModel::where('status', 'publish')
            //     ->where(function ($q) use ($keyword) {
            //         $q->where('title', 'LIKE', "%$keyword%")
            //         ->orWhere('content', 'LIKE', "%$keyword%");
            //     })
            //     ->with('categories')
            //     ->latest()
            //     ->paginate(10);
            $keyword = request('s');
            $perPage = get_option('posts_per_page');

            $postsQuery = \BmAdmin\Modules\Post\Models\PostModel::where('status', 'publish')
                ->where(function ($query) use ($keyword) {
                    $query->where('title', 'LIKE', "%$keyword%")
                        ->orWhere('content', 'LIKE', "%$keyword%");
                })
                ->with('categories')
                ->latest();

            // $posts = $postsQuery->paginate($perPage)->appends(['s' => $keyword]);
            // Ngoài ra: Nếu bạn có thêm các filter khác như category, tag..., bạn có thể làm như sau:
            // Cách này sẽ giữ lại toàn bộ query string hiện có.
            $posts = $postsQuery->paginate($perPage)->appends(request()->query());
            get_template_part('template-parts/search/content', ['keyword' => $keyword, 'posts' => $posts, 'id' => $id]);
        }

        function customFormSearchArgs($args) {
            $pageID = get_page_id_by_template('page-templates/search');
            if($pageID) {
                $link = get_page_link($pageID);
                $args['formAction'] = $link;   
            }
            
            return $args;           
        }
    }

    new PageSearch;