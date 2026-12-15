<?php
class PagePDF
{
    public static function init()
    {
        add_action('bm_content_page_pdf', [self::class, "contentPagePDF"]);
    }
    
    public static function contentPagePDF($id)
    {
        $pageModel = get_page($id);
        $data = $pageModel ? $pageModel->toArray() : [];
        $dataACF = get_fields($id) ?: [];
        $data = array_merge($data, $dataACF);
        
        get_template_part('template-parts/pdf/content', $data);
    }
}

PagePDF::init();