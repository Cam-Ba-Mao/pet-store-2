<?php
class PageTag
{
    public static function init()
    {
        add_action('bm_content_post_tag', [self::class, "pageTagContent"], 10, 3);
    }

    public static function pageTagContent($id = null)
    {
        $pageData = [];
        $pageACF = [];
        $data = array_merge($pageData, $pageACF);

        $perPage = get_option('posts_per_page');
        $lang = frontend_locale();

        // Lấy danh sách tags theo ngôn ngữ
        $tagIds = DB::table('bm_translations')
            ->where('object_type', 'post_tag')
            ->where('lang', $lang)
            ->pluck('object_id');

        $allTags = \BmAdmin\Modules\Post\Models\TagModel::whereIn('id', $tagIds)->get();

        // 🟢 Tận dụng helper get_tag()
        $activeTag = get_tag(config('current_tag_id'));

        $posts = get_posts([
            'tag'             => $activeTag?->id,
            'posts_per_page'  => $perPage,
            'paginate'        => true,
            'with_categories' => true,
            'orderby'         => 'bm_posts.updated_at',
            'order'           => 'desc',
        ]);

        get_template_part('template-parts/tag/content', [
            'posts'     => $posts,
            'tags'      => $allTags,
            'activeTag' => $activeTag,
            'data'      => $data
        ]);
    }
}
PageTag::init();