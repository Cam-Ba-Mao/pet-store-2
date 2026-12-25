<?php
    class PageDefault
    {
        function __construct()
        {
            add_action('page_style_default', [$this, 'style']);
            add_action('bm_content_page_default', [$this, 'content']);
        }

        function style()
        {
            bm_enqueue_style('default', petstore_dist('css/pages/general.min.css'), true);
        }

        function content($id)
        {
            get_template_part('template-parts/default/content', ['page' => petstore_page_data($id)]);
        }
    }

    new PageDefault;
