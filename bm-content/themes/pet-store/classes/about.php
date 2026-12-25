<?php
    class PageAbout
    {
        function __construct()
        {
            add_action('page_style_page-templates/about', [$this, 'style']);
            add_action('bm_content_page_about', [$this, 'content']);
        }

        function style()
        {
            bm_enqueue_style('about-us', petstore_dist('css/pages/about-us.min.css'), true);
        }

        function content($id)
        {
            $data = petstore_page_data($id);
            get_template_part('template-parts/about-us/content', $data);
            get_template_part('template-parts/about-us/faq', $data);
        }
    }

    new PageAbout;
