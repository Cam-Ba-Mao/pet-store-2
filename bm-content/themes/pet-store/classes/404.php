<?php
    class Page404
    {
        public static function init()
        {
            add_action('page_style_page-templates/404', [self::class, 'style']);
            add_action('default404_style', [self::class, 'style']);
        }

        public static function style()
        {
            bm_enqueue_style('404', petstore_dist('css/pages/404.min.css'), true);
        }
    }

    Page404::init();
