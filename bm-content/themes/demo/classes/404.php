<?php
// 🟢 Tối ưu (Dùng static, không cần new Class):
class Page404
{
    public static function init()
    {
        add_action('page_style_page-templates/404', [self::class, "page404Style"]);
        add_action('bm_content_page_404', [self::class, "page404Content"]);
    }

    public static function page404Style($id) {
        bm_enqueue_style('404', get_template_directory_uri() . '/html/dist/css/pages/404.min.css', true);
    }

    public static function page404Content($id) {
        $data = get_page($id);
        get_template_part('template-parts/404/content', ['page' => $data]);
    }
}
Page404::init();