<?php
class PageJournal
{
    public static function init()
    {
        add_action('bm_content_page_journal', [self::class, "contentPageJournal"], 10, 1);
    }
    
    public static function contentPageJournal($id)
    {
        $pageModel = get_page($id);
        $data = $pageModel ? $pageModel->toArray() : [];
        $dataACF = get_fields($id) ?: [];
        $data = array_merge($data, $dataACF);
        
        get_template_part('template-parts/journal/content', $data);
        get_template_part('template-parts/common/subscribe-section');
    }
}

PageJournal::init();