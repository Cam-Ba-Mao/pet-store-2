<?php
    class PageBlog
    {
        function __construct()
        {
            $this->index();
        }
        
        function index()
        {
            // Hook Page Template
            add_action('page_style_page-templates/blog', [$this, "pageBlogStyle"]);
            add_action('page_script_page-templates/blog', [$this, "pageBlogScript"]);
            // Hook Category Page
            add_action('archive_postcategory_style', [$this, "pageBlogStyle"]);
            add_action('archive_postcategory_script', [$this, "pageBlogScript"]);
            add_action('bm_content_page_blog', [$this, "pageBlogContent"], 10, 3);
            // add_filter('nav_menu_css_class_page-templates/blog',[$this, 'contentMenuNav'], 10, 3);
        }

        function pageBlogStyle($id) {
            bm_enqueue_style('blog-sections', get_template_directory_uri() . '/html/dist/css/pages/blog-sections.min.css', true);
            bm_enqueue_style('blog', get_template_directory_uri() . '/html/dist/css/pages/blog.min.css', true);
        }

        function pageBlogScript($id) {
            bm_enqueue_script('blog', get_template_directory_uri() . '/html/dist/js/pages/blog.min.js', true);
        }

        public function contentMenuNav($classes, $menu, $data) {
            if(in_array('current-menu-item', $classes)) {
                $classes = array_diff($classes, ['current-menu-item']);
                array_push($classes, 'active');
            }
            return $classes;
        }

        function pageBlogContent($id = null)
        {
            $pageData = [];
            $pageACF = [];

            // Nếu có ID (tức là đang render page template)
            if ($id) {
                $pageModel = \BmAdmin\Modules\Page\Models\PageModel::find($id);
                if ($pageModel) {
                    $pageData = $pageModel->toArray();
                    $pageACF = get_fields($id);
                }
            }

            $data = array_merge($pageData, $pageACF);

            $pageID = get_page_id_by_template('page-templates/blog');
            $linkPage = get_page_link($pageID);
            $perPage = get_option('posts_per_page');
            
            // 🔥 Lấy ngôn ngữ hiện tại (vi, en,...)
            $lang = frontend_locale();
            // 🔥 Lọc danh mục theo ngôn ngữ

            $categoryIds = DB::table('bm_translations')
                ->where('object_type', 'post_category')
                ->where('lang', $lang)
                ->pluck('object_id');

            $categories = \BmAdmin\Modules\Post\Models\PostCategoryModel::whereIn('id', $categoryIds)->get();

            $activeCategory = null;
            $postsQuery = \BmAdmin\Modules\Post\Models\PostModel::query()
                ->select('bm_posts.*')
                ->join('bm_translations', function ($join) {
                    $join->on('bm_posts.id', '=', 'bm_translations.object_id')
                        ->where('bm_translations.object_type', '=', 'post');
                })
                ->where('bm_translations.lang', $lang)
                ->where('bm_posts.status', 'publish')
                ->with('categories');


            // Nếu đang là category archive
            if (is_category()) {
                $category = get_current_category(); // => helper trả về CategoryModel hiện tại
                if ($category) {
                    $activeCategory = $category;
                    $postsQuery->whereHas('categories', function ($query) use ($category) {
                        $query->where('id', $category->id);
                    });
                }
            }

            $posts = $postsQuery->paginate($perPage);

            get_template_part('template-parts/blog/content', [
                'posts' => $posts,
                'categories' => $categories,
                'activeCategory' => $activeCategory,
                'linkPage' => $linkPage,
                'data' => $data
            ]);
        }
    }
    new PageBlog;