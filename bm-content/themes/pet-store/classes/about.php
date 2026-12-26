<?php
    class PageAbout
    {
        function __construct()
        {
            $this->index();
        }
        
        function index()
        {
            add_action('page_style_page-templates/about', [$this, "pageAboutStyle"]);
            add_action('page_script_page-templates/about', [$this, "pageAboutScript"]);
            add_action('bm_content_page_about', [$this, "contentPageAbout"], 10, 1);
        }
        
        function pageAboutStyle($id) {
            bm_enqueue_style('about-us', get_template_directory_uri() . '/html/dist/css/pages/about-us.min.css', true);
        }
        
        function pageAboutScript($id) {
            bm_enqueue_script('about-us', get_template_directory_uri() . '/html/dist/js/pages/about-us.min.js', true);
        }

        function contentPageAbout($id)
        {
            $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();
            if (empty($data)) {
                $data = [];
            }

            $dataACF = get_fields($id);
            if (empty($dataACF)) {
                $dataACF = [];
            }

            $data = array_merge($data, $dataACF);
            
            get_template_part('template-parts/about-us/content', $data);
            get_template_part('template-parts/about-us/faq',  $data);
        }
    }

    new PageAbout;