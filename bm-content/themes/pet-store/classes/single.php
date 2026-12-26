<?php
    class PageSingle
    {
        function __construct()
        {
            $this->index();
        }
        
        function index()
        {
            add_action('post_style', [$this, "postStyle"]);
            add_action('post_script', [$this, "postScript"]);
            add_action('bm_content_post_single', [$this, "postContent"], 10, 1);
        }

        function postStyle($id) {
            bm_enqueue_style('post-sections', get_template_directory_uri() . '/html/dist/css/pages/blog-single-sections.min.css', true);
            bm_enqueue_style('post', get_template_directory_uri() . '/html/dist/css/pages/blog-single.min.css', true);
        }

        function postScript($id) {
            bm_enqueue_script('post-sections', get_template_directory_uri() . '/html/dist/js/pages/blog-single-sections.min.js', true);
            bm_enqueue_script('post-single', get_template_directory_uri() . '/html/dist/js/pages/blog-single.min.js', true);
        }

        function postContent($post)
        {
            // dd($post);
            // dd(is_singular('post'));
            get_template_part('template-parts/blog-single/breadcrumb', ['post' => $post]);
            get_template_part('template-parts/blog-single/content', ['post' => $post]);
            get_template_part('template-parts/common/related-blog');
        }
    }

    new PageSingle;