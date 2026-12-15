<?php
class PageSingle
{   
    public static function init()
    {
        add_action('bm_content_post_single', [self::class, "postContent"], 10, 1);
    }

    public static function postContent($post)
    {
        get_template_part('template-parts/blog-single/breadcrumb', ['post' => $post]);
        get_template_part('template-parts/blog-single/content', ['post' => $post]);
    }
}

PageSingle::init();