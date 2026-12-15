<?php 
namespace BmContent\Plugins\BmOptimize\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class Admin {
    public static function init() {            
        add_filter('admin_menu', [self::class, 'register_admin_menu']);   
        add_action('save_post', [self::class, 'savePost'], 10, 3);
        add_action('save_category', [self::class, 'saveCategory'], 10, 2);
    }

    public static function register_admin_menu($menus) {
        $optionMenu = array_pop($menus);
        $formMenu = array(
            'title' => 'BM Optimize',
            'route' => 'bm-optimize',
            'icon'  => [
                'svg' => '<?xml version="1.0" encoding="UTF-8" standalone="no"?><svg height=16 id=svg4316 version=1.1 viewBox="0 0 16 16"width=16 xmlns=http://www.w3.org/2000/svg xmlns:cc=http://creativecommons.org/ns# xmlns:dc=http://purl.org/dc/elements/1.1/ xmlns:rdf=http://www.w3.org/1999/02/22-rdf-syntax-ns# xmlns:svg=http://www.w3.org/2000/svg><defs id=defs4318 /><metadata id=metadata4321><rdf:RDF><cc:Work rdf:about=""><dc:format>image/svg+xml</dc:format><dc:type rdf:resource=http://purl.org/dc/dcmitype/StillImage /><dc:title></dc:title></cc:Work></rdf:RDF></metadata><g id=layer1><path class=st17 d="m 10.768809,6.7616051 0,0 c -0.01688,-0.016878 -0.02531,-0.042181 -0.03374,-0.067499 -0.0084,-0.00839 -0.0084,-0.016878 -0.01688,-0.033743 C 9.9926112,5.1923366 8.2208557,4.5848781 6.7443912,5.2935797 5.6729005,5.8082328 5.0570043,6.8881613 5.065442,8.0018365 4.4579822,7.3100076 3.6986584,6.7953545 2.8549642,6.4916253 3.2683743,5.0657831 4.255496,3.8171166 5.6897746,3.1252878 8.3642832,1.8344368 11.570319,2.9396744 12.886481,5.5888726 13.451755,6.7278596 14.649801,7.3521921 15.847846,7.234075 15.763482,6.33976 15.518805,5.4370086 15.105396,4.5764404 13.215521,0.6870134 8.5330226,-0.94131627 4.6435943,0.94012179 2.323437,2.0622334 0.80478814,4.1799044 0.35763132,6.5338098 2.4162438,6.424129 4.4326717,7.5040574 5.4366662,9.4361167 l 0.00839,0 c 0.7593192,1.3752203 2.4720178,1.9404953 3.906296,1.2486673 1.0461798,-0.506218 1.6536408,-1.5355238 1.6789508,-2.6154512 0.582148,0.7087018 1.333035,1.2486668 2.159856,1.5777064 -0.438721,1.3583478 -1.400533,2.5479548 -2.792627,3.2144788 -2.5901387,1.248658 -5.6780574,0.253104 -7.0617151,-2.227357 l 0,0 C 2.7621048,9.4529894 1.5134383,8.8202191 0.28164592,8.9720844 0.38288765,9.7989046 0.61912331,10.617287 0.9987852,11.401922 c 1.8814368,3.897864 6.563937,5.526198 10.4618008,3.64476 2.244226,-1.088369 3.737562,-3.104796 4.235342,-5.3743323 -1.999554,0.042181 -3.948486,-1.0293063 -4.92717,-2.9107433 z"id=path57 style=fill:#a7aaad /></g></svg>'
            ],
            'menu_order' => 12,
            'children' => array(
                array(
                    'title' => 'Minify',
                    'route' => 'bm-optimize',
                ),
                array(
                    'title' => 'Hình ảnh',
                    'route' => 'bm-optimize/images',
                ),
                array(
                    'title' => 'Cache',
                    'route' => 'bm-optimize/cache',
                ),
            )
        );

        // Chuyển từng phần tử trong children thành object
        $formMenu['children'] = array_map(function ($child) {
            return (object) $child;
        }, $formMenu['children']);

        // Ép toàn bộ $formMenu thành object
        $formMenu = (object) $formMenu;

        // dd($menus, $optionMenu);
        
        $menus = array_merge($menus, array('form' => $formMenu, 'options' => $optionMenu));
        // ✅ Chuyển thành array thường để sort
        $menus = array_values($menus);

        // ✅ Sắp xếp lại theo menu_order nếu có
        usort($menus, function ($a, $b) {
            return ($a->menu_order ?? 999) <=> ($b->menu_order ?? 999);
        });

        return $menus;
    }

    /**
     * @param int $id ID của đối tượng
     * @param object|null $post Instance Model của Post hoặc Page
     * @param bool $isNew Trạng thái tạo mới hay cập nhật
     */
    public static function savePost($id, $post = null, $isNew = false) {
        if (!$post) return;

        // 1. Xác định loại Taxonomy / Post Type (Page hay Post)
        $postType = 'post';
        if ($post instanceof \BmAdmin\Modules\Page\Models\PageModel) {
            $postType = 'page';
        }

        // 2. Lấy URL chính xác thông qua helper get_permalink sẵn có
        $postUrl = get_permalink($post, $postType);

        if (!empty($postUrl)) {
            // Xóa cache riêng của Trang / Bài viết này
            bm_clear_cache_by_url($postUrl);
        }

        // 3. Xóa thêm Cache Trang chủ (Vì bài viết mới/sửa có thể ảnh hưởng đến danh sách ở Trang chủ)
        bm_clear_cache_by_url(url('/'));
        
        // Nếu trang web có đa ngôn ngữ, dọn luôn cache trang chủ các ngôn ngữ khác
        if (function_exists('pll_get_languages_data')) {
            $languages = pll_get_languages_data()['collection'] ?? [];
            foreach ($languages as $lang) {
                bm_clear_cache_by_url(url('/' . $lang->code));
            }
        }
    }

    /**
     * @param int $id ID của Chuyên mục
     * @param object|null $category Instance Model của PostCategoryModel
     */
    public static function saveCategory($id, $category = null) {
        if (!$category) return;

        // 1. Lấy URL chuẩn của Chuyên mục vừa sửa/lưu bằng get_category_link
        $categoryUrl = get_category_link($category);

        if (!empty($categoryUrl)) {
            // Xóa cache riêng của trang Chuyên mục này
            bm_clear_cache_by_url($categoryUrl);
        }

        // 2. Xóa thêm Cache Trang chủ (vì trang chủ có thể có danh sách chuyên mục hoặc tin tức mới)
        bm_clear_cache_by_url(url('/'));

        // 3. Nếu hệ thống có đa ngôn ngữ, xóa cache Chuyên mục & Trang chủ của các ngôn ngữ khác
        if (function_exists('pll_get_languages_data')) {
            $languages = pll_get_languages_data()['collection'] ?? [];
            foreach ($languages as $lang) {
                // Lấy link category theo từng ngôn ngữ tương ứng
                $langCategoryUrl = get_category_link($category, $lang->code);
                bm_clear_cache_by_url($langCategoryUrl);
                
                // Xóa trang chủ từng ngôn ngữ
                bm_clear_cache_by_url(url('/' . $lang->code));
            }
        }
    }
}