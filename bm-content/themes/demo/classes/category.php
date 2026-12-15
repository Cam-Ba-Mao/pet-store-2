<?php
class PageCategory
{   
    public static function init()
    {
        add_action('bm_content_post_category', [self::class, "pageBlogContent"], 10, 3);
    }

    public static function pageBlogContent($id = null)
    {
        $pageData = [];
        $pageACF = [];

        if ($id) {
            $pageModel = get_page($id);
            $data = $pageModel ? $pageModel->toArray() : [];

            $dataACF = [];
            if (function_exists('get_fields')) {
                $fields = get_fields($id);
                if (is_array($fields)) {
                    $dataACF = $fields;
                }
            }
        }

        $data = array_merge($data, $dataACF);

        $pageID = get_page_id_by_template('page-templates/blog');
        $linkPage = get_page_link($pageID);
        $perPage = get_option('posts_per_page');
        
        // 🟢 Lấy danh sách Categories đã tự động lọc theo ngôn ngữ qua Helper
        $categories = get_categories();

        $activeCategory = is_category() ? get_current_category() : null;

        // 🟢 Tận dụng get_posts() Helper để không phải JOIN DB thủ công
        $posts = get_posts([
            'category'        => $activeCategory?->id,
            'posts_per_page'  => $perPage,
            'paginate'        => true,
            'with_categories' => true,
        ]);

        get_template_part('template-parts/blog/content', [
            'posts'          => $posts,
            'categories'     => $categories,
            'activeCategory' => $activeCategory,
            'linkPage'       => $linkPage,
            'data'           => $data
        ]);
    }
}
PageCategory::init();