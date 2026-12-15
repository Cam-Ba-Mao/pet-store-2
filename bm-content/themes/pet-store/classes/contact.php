<?php
    class PageContact
    {
        function __construct()
        {
            $this->index();
        }
        
        function index()
        {
            add_action('page_style_page-templates/contact', [$this, "pageContactStyle"]);
            // add_action('page_script_page-templates/contact', [$this, "pageContactScript"]);
            add_action('bm_content_page_contact', [$this, "pageContactContent"], 10, 1);
        }

        function pageContactStyle($page) {
            bm_enqueue_style('contact', get_template_directory_uri() . '/html/dist/css/pages/contact.min.css', true);
        }

        function pageContactScript($id) {
            bm_enqueue_script('contact', get_template_directory_uri() . '/html/dist/js/pages/contact.min.js', true);
        }

        function pageContactContent($id)
        {
            $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();;
            if (empty($data)) {
                $data = [];
            }
            $dataACF = get_fields($id);
            if (empty($dataACF)) {
                $dataACF = [];
            }
            $data = array_merge($data, $dataACF);

            get_template_part('template-parts/contact/content', $data);
        }
    }

    new PageContact;