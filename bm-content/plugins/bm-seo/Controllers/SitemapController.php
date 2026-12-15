<?php
namespace BmContent\Plugins\BmSEO\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\Post\Models\PostModel;
use BmAdmin\Modules\Post\Models\PostCategoryModel;
use BmAdmin\Modules\Page\Models\PageModel;

class SitemapController extends BaseController
{
    function index(Request $request) {
        if ($request->isMethod('post')) {
            $enabledPosttypes = $request->input('posttypes', []); 
            update_option('bm_seo_sitemap_posttypes', $enabledPosttypes);
            return redirect(admin_url(SCREEN_ID))->with('success', 'Đã cập nhật sitemap thành công!');
        }

        $posttypes = get_option('bm_seo_sitemap_posttypes', ['page', 'post', 'category']);

        return view('bm-seo::sitemap.index', [
            'sitemapUrl' => url('/sitemap.xml'),
            'posttypes' => $posttypes,
        ]);
    }

    /**
     * Helper lấy mã ngôn ngữ an toàn (Fallback nếu không cài Plugin Lang)
     */
    private function getItemLang($id, $taxonomy)
    {
        if (function_exists('get_translation')) {
            $tr = get_translation($id, $taxonomy);
            return $tr->lang ?? null;
        }
        return null;
    }

    /**
     * Render Sitemap Index Tổng (sitemap.xml)
     */
    public function renderSitemapIndex()
    {
        // if ((int) get_option('blog_public', 1) !== 1) {
        //     abort(404, 'Sitemap is disabled on non-public sites.');
        // }

        // 🎯 Đặt giá trị mặc định là ['page', 'post', 'category'] nếu chưa từng lưu cấu hình
        $enabledPosttypes = get_option('bm_seo_sitemap_posttypes', ['page', 'post', 'category']);
        $sitemaps = [];

        // 1. Trang / Page
        if (in_array('page', $enabledPosttypes)) {
            $lastPage = PageModel::where('status', 'publish')->latest('updated_at')->first();
            $sitemaps[] = [
                'loc' => url('/page-sitemap.xml'),
                'lastmod' => $lastPage ? $lastPage->updated_at->toAtomString() : now()->toAtomString(),
            ];
        }

        // 2. Bài viết / Post
        if (in_array('post', $enabledPosttypes)) {
            $lastPost = PostModel::where('status', 'publish')->latest('updated_at')->first();
            $sitemaps[] = [
                'loc' => url('/post-sitemap.xml'),
                'lastmod' => $lastPost ? $lastPost->updated_at->toAtomString() : now()->toAtomString(),
            ];
        }

        // --- Danh mục Bài viết / Category (Kiểm tra độc lập với news) ---
        if (in_array('category', $enabledPosttypes)) {
            $lastCat = PostCategoryModel::latest('updated_at')->first();
            $sitemaps[] = [
                'loc' => url('/category-sitemap.xml'),
                'lastmod' => $lastCat ? $lastCat->updated_at->toAtomString() : now()->toAtomString(),
            ];
        }

        // 🎯 [HOOK]: Cho phép các plugin khác bổ sung sitemap con vào Index
        $sitemaps = apply_filters('bm_sitemap_index_items', $sitemaps, $enabledPosttypes);

        return response()->view('bm-seo::sitemap.sitemap-index', compact('sitemaps'), 200)
                        ->header('Content-Type', 'text/xml');
    }

    /**
     * Render các Sitemap con (page-sitemap.xml, post-sitemap.xml, category-sitemap.xml, v.v.)
     */
    public function renderSubSitemap($type)
    {
        // if ((int) get_option('blog_public', 1) !== 1) {
        //     abort(404, 'Sitemap is disabled on non-public sites.');
        // }

        // 🎯 Đặt giá trị mặc định là ['page', 'post', 'category'] nếu chưa từng lưu cấu hình
        $enabledPosttypes = get_option('bm_seo_sitemap_posttypes', ['page', 'post', 'category']);
        $urls = [];

        // 1. XỬ LÝ PAGE SITEMAP
        if ($type === 'page' && in_array('page', $enabledPosttypes)) {
            $pages = PageModel::where('status', 'publish')->get();
            $homepageId = get_option('page_on_front');
         
            foreach ($pages as $page) {
                $isNoindex = get_page_meta($page->id, 'noindex', true);
                if ($isNoindex == '1') continue;

                $lang = $this->getItemLang($page->id, 'page');
                $permalink = $lang ? get_permalink($page, 'page', $lang) : get_permalink($page, 'page');

                $urls[] = [
                    'loc' => $permalink,
                    'lastmod' => $page->updated_at->toAtomString(),
                    'changefreq' => ($page->id == $homepageId) ? 'daily' : 'weekly',
                    'priority' => ($page->id == $homepageId) ? '1.0' : '0.8',
                ];
            }
        }

        // 2. XỬ LÝ POST SITEMAP
        if ($type === 'post' && in_array('post', $enabledPosttypes)) {
            $posts = PostModel::with('categories')->where('status', 'publish')->get();

            foreach ($posts as $post) {
                $isNoindex = get_post_meta($post->id, 'noindex', true);
                if ($isNoindex != '1') {
                    $lang = $this->getItemLang($post->id, 'post');
                    $permalink = $lang ? get_permalink($post, 'post', $lang) : get_permalink($post, 'post');

                    $urls[] = [
                        'loc' => $permalink,
                        'lastmod' => $post->updated_at->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.7',
                    ];
                }
            }
        }

        // 🎯 3. XỬ LÝ CATEGORY SITEMAP
        if ($type === 'category' && in_array('category', $enabledPosttypes)) {
            $categories = PostCategoryModel::all();
            foreach ($categories as $cat) {
                $lang = $this->getItemLang($cat->id, 'post_category');
                $catLink = $lang ? get_category_link($cat, $lang) : get_category_link($cat);

                $urls[] = [
                    'loc' => $catLink,
                    'lastmod' => $cat->updated_at->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            }
        }

        // 🎯 [HOOK]: Cho phép plugin bên ngoài tự xử lý và trả về URLs theo $type
        $urls = apply_filters("bm_sitemap_urls_{$type}", $urls, $enabledPosttypes);

        return response()->view('bm-seo::sitemap.xml', compact('urls'), 200)
                        ->header('Content-Type', 'text/xml');
    }

    public function renderRobots()
    {
        $content = get_option('bm_seo_robots_content', "User-agent: *\nDisallow: /bm-admin");        
        return response($content, 200)->header('Content-Type', 'text/plain');
    }

    public function renderLLMS()
    {
        $siteName = get_option('blogname', 'My Website');
        $siteDescription = get_option('blogdescription', '');
        
        $content = "# $siteName\n";
        $content .= "> $siteDescription\n\n";

        // 1. Trang (Pages)
        $pages = PageModel::where('status', 'publish')->get();
        if ($pages->count() > 0) {
            $content .= "## Trang\n";
            foreach ($pages as $page) {
                $lang = $this->getItemLang($page->id, 'page');
                $url = $lang ? get_permalink($page, 'page', $lang) : get_permalink($page, 'page');
                $content .= "- [{$page->title}]($url)\n";
            }
            $content .= "\n";
        }

        // 2. Bài viết (Posts)
        $posts = PostModel::with('categories')->where('status', 'publish')->latest()->limit(50)->get();
        if ($posts->count() > 0) {
            $content .= "## Bài viết\n";
            foreach ($posts as $post) {
                $lang = $this->getItemLang($post->id, 'post');
                $url = $lang ? get_permalink($post, 'post', $lang) : get_permalink($post, 'post');
                $content .= "- [{$post->title}]($url)\n";
            }
            $content .= "\n";
        }

        // Danh mục Bài viết
        $postCategories = \BmAdmin\Modules\Post\Models\PostCategoryModel::all();
        if ($postCategories->count() > 0) {
            $content .= "## Danh mục bài viết\n";
            foreach ($postCategories as $cat) {
                $lang = $this->getItemLang($cat->id, 'post_category');
                $url = $lang ? get_category_link($cat, $lang) : get_category_link($cat);
                $content .= "- [{$cat->title}]($url)\n";
            }
            $content .= "\n";
        }

        // 🎯 [HOOK]: Thêm nội dung custom vào llms.txt từ các plugin khác
        $content = apply_filters('bm_llms_content', $content);

        return response($content, 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET');
    }
}