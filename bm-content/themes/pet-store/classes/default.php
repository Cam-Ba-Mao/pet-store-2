<?php
    class PageDefault
    {
        function __construct()
        {
            $this->index();
        }
        
        function index()
        {
            add_action('page_style_default', [$this, "pageDefaultStyle"]);
            add_action('bm_content_page_default', [$this, "contentPageDefault"]);
        }

        function pageDefaultStyle() {
            bm_enqueue_style('default', get_template_directory_uri() . '/html/dist/css/pages/general.min.css', true);

        }

        function contentPageDefault($id)
        {
            $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id);
            if (empty($data)) {
                $data = [];
            }
            get_template_part('template-parts/default/content', ['page' => $data]);
        }
    }

    new PageDefault;