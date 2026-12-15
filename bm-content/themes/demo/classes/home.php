<?php
class PageHome
{   
    public static function init()
    {
        add_action('bm_content_page_home', [self::class, "pageHomeContent"]);
    }

    public static function pageHomeContent($id)
    {
        $pageModel = get_page($id);
        $data = $pageModel ? $pageModel->toArray() : [];

        $dataACF = [];
        if (function_exists('get_fields')) {
            $fields = get_fields($id);
            if (is_array($fields)) {
                $dataACF = $fields;
            }
        }

        $data = array_merge($data, $dataACF);
        
        get_template_part('template-parts/home/hero', $data);
        get_template_part('template-parts/home/services', $data);
        get_template_part('template-parts/home/about', $data);
        get_template_part('template-parts/home/contact', $data);
        // get_template_part('template-parts/common/subscribe-section');
    }
}

PageHome::init();