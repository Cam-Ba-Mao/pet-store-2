<?php
    use BmAdmin\Modules\Post\Models\PostCategoryModel;
    use BmAdmin\Modules\Post\Models\PostModel;

    class PageBlog
    {
        function __construct()
        {
            add_action('page_style_page-templates/blog', [$this, 'style']);
            add_action('archive_post_category_style', [$this, 'style']);
            add_action('bm_content_page_blog', [$this, 'content']);
        }

        function style()
        {
            bm_enqueue_style('blog', petstore_dist('css/pages/blog.min.css'), true);
        }

        function content($id = null)
        {
            $data = $id ? petstore_page_data($id) : [];
            $lang = frontend_locale();
            $activeCategory = is_category() ? get_current_category() : null;

            // Không có bm-lang thì hai filter này trả nguyên truy vấn
            $categories = apply_filters('category_filter_by_lang', PostCategoryModel::query(), $lang)->get();
            $query = apply_filters(
                'posts_filter_by_lang',
                PostModel::query()->select('bm_posts.*')->where('bm_posts.status', 'publish'),
                ['lang' => $lang]
            );

            if ($activeCategory) {
                $query->whereHas('categories', fn ($q) => $q->where('id', $activeCategory->id));
            }

            get_template_part('template-parts/blog/content', [
                'posts' => $query->orderByDesc('bm_posts.created_at')->paginate((int) get_option('posts_per_page') ?: 9),
                'categories' => $categories,
                'activeCategory' => $activeCategory,
                'blogUrl' => petstore_page_url('blog'),
                'title' => $activeCategory->title ?? $data['title'] ?? __('theme::post.news'),
            ]);
        }
    }

    new PageBlog;
