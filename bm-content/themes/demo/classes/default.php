<?php
class PageDefault
{
    public static function init()
    {
        add_action('bm_content_page_default', [self::class, "contentPageDefault"]);
    }

    public static function contentPageDefault($id)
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

        get_template_part('template-parts/default/content', $data);
    }
}

PageDefault::init();