<?php
    class PageSingle
    {
        function __construct()
        {
            add_action('post_style', [$this, 'style']);
            add_action('post_script', [$this, 'script']);
            add_action('bm_content_post_single', [$this, 'content']);
        }

        function style()
        {
            bm_enqueue_style('post', petstore_dist('css/pages/blog-single.min.css'), true);
        }

        function script()
        {
            bm_enqueue_script('post', petstore_dist('js/pages/blog-single.min.js'), true);
        }

        function content($post)
        {
            get_template_part('template-parts/blog-single/content', ['post' => $post]);
            get_template_part('template-parts/common/related-blog', [
                'title' => __('theme::home.other_articles'),
                'exclude' => $post->id,
            ]);
        }
    }

    new PageSingle;
