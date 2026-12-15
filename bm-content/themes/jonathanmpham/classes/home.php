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
        $dataACF = get_fields($id) ?: [];
        $data = array_merge($data, $dataACF);

        $seoIndexable = \Illuminate\Support\Facades\DB::table('bm_seo_indexable')
            ->where('object_id', $id ?? 0)
            ->where('object_type', 'page')
            ->first();

        // Gán mặc định trước
        $data['seoTitle'] = $data['title'] ?? '';

        if ($seoIndexable && !empty($seoIndexable->seo_title)) {
            $data['seoTitle'] = $seoIndexable->seo_title;
        }
        
        // dd($data);
        get_template_part('template-parts/home/intro', $data);
        get_template_part('template-parts/home/about-story', $data);
        get_template_part('template-parts/home/newsletter', $data);
        get_template_part('template-parts/home/home-blog', $data);
        get_template_part('template-parts/common/subscribe-section');
    }
}

PageHome::init();