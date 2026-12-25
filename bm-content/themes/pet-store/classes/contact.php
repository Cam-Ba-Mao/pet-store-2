<?php
    class PageContact
    {
        function __construct()
        {
            add_action('page_style_page-templates/contact', [$this, 'style']);
            add_action('bm_content_page_contact', [$this, 'content']);
        }

        function style()
        {
            bm_enqueue_style('contact', petstore_dist('css/pages/contact.min.css'), true);
        }

        function content($id)
        {
            get_template_part('template-parts/contact/content', petstore_page_data($id));
        }
    }

    new PageContact;
