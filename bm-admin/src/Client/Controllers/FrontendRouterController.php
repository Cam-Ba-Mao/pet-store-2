<?php
namespace BmAdmin\Client\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;
use Illuminate\Routing\Controller as LaravelController;
use Illuminate\Support\Facades\DB;
use BmAdmin\Modules\Page\Models\PageModel;
use BmAdmin\Modules\Post\Models\PostModel;
use BmAdmin\Modules\Post\Models\PostCategoryModel;
use BmAdmin\Modules\Post\Models\TagModel;

class FrontendRouterController extends LaravelController
{
    public function handle(Request $request, $langOrSlug = null, $slug = null)
    {
        // dd([
        //     'path' => $request->path(),
        //     'langOrSlug' => $langOrSlug,
        //     'slug' => $slug,
        // ]);

        // =========================================================================
        // 🔥 1. CHUẨN HÓA TRAILING SLASH CHO CẢ APACHE & NGINX
        // =========================================================================
        $path = $request->path(); 
        $fullUrl = $request->fullUrl();

        $cleanPath = rtrim($path, '/');
        $extension = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));

        // Danh sách đuôi file tĩnh chuẩn
        $staticExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'css', 'js', 'pdf', 'zip', 'woff', 'woff2', 'ttf', 'eot'];

        $isUploadFolder = str_starts_with($cleanPath, 'uploads/');
        $hasInvalidImageExt = preg_match('/\.(png|jpe?g|gif|webp|svg|ico)[a-z0-9]+$/i', $cleanPath);

        if ((!empty($extension) && in_array($extension, $staticExtensions)) || $isUploadFolder || $hasInvalidImageExt) {
            abort(404);
        }

        if ($request->isMethod('get') 
            && !str_starts_with($path, 'bm-admin') 
            && !str_starts_with($path, 'bm-login')
            && empty($extension)
            && !empty($path) 
        ) {
            $structure = get_option('permalink_structure', '/%postname%/');
            $shouldHaveTrailingSlash = str_ends_with(rtrim($structure, ' '), '/');

            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            $urlPath = parse_url($requestUri, PHP_URL_PATH); 

            if (!empty($urlPath) && $urlPath !== '/') {
                $hasTrailingSlashInRequest = str_ends_with($urlPath, '/');

                if ($shouldHaveTrailingSlash && !$hasTrailingSlashInRequest) {
                    $queryString = parse_url($requestUri, PHP_URL_QUERY);
                    $newUrl = url(rtrim($path, '/')) . '/' . ($queryString ? '?' . $queryString : '');
                    return $this->redirectWithoutCache($newUrl);
                }

                if (!$shouldHaveTrailingSlash && $hasTrailingSlashInRequest) {
                    $queryString = parse_url($requestUri, PHP_URL_QUERY);
                    $newUrl = url(rtrim($path, '/')) . ($queryString ? '?' . $queryString : '');
                    return $this->redirectWithoutCache($newUrl);
                }
            }
        }
        
        $hideDefaultLang = get_option('hide_default_lang') == 1;
        $currentRoute = $request->route();
        
        $hasLangPrefix = false;
        $lang = app()->getLocale(); 

        if ($currentRoute && $currentRoute->hasParameter('lang')) {
            $lang = $currentRoute->parameter('lang');
            $hasLangPrefix = true;
        } else {
            $slug = $langOrSlug; 
        }

        $path = $request->path(); 
        $activeLangsRegex = has_filter('pll_get_active_languages_regex')
            ? apply_filters('pll_get_active_languages_regex', '')
            : 'vi|en';

        // Detect nếu URL có prefix ngôn ngữ nhưng plugin Polylang tắt
        if (!has_filter('get_translation_by_slug')) {
            if (preg_match('#^(' . $activeLangsRegex . ')(/.*)?$#', $path, $m)) {
                $slugWithoutPrefix = ltrim(substr($path, strlen($m[1])), '/');
                return $this->redirectWithoutCache('/'.$slugWithoutPrefix);
            }
        }

        // =========================================================================
        // 🔥 2. XỬ LÝ ĐA NGÔN NGỮ (POLYLANG / BM-LANG) - ĐÃ SỬA TRAILING SLASH
        // =========================================================================
        if (has_filter('get_translation_by_slug')) {

            // Lấy cấu hình permalink để biết có dùng / ở cuối không
            $structure = get_option('permalink_structure', '/%postname%/');
            $trailingSlash = str_ends_with(trim($structure), '/') ? '/' : '';

            if (!$hasLangPrefix) {
                // TRƯỜNG HỢP A: Yêu cầu HIỆN ngôn ngữ mặc định (hide_default_lang = 0)
                if (!$hideDefaultLang) {
                    $slugForCheck = $this->stripBasePrefixes($slug);
                    $translated = apply_filters('get_translation_by_slug', $slugForCheck, null);

                    $targetLang = $translated ? $translated->lang : $lang;

                    // TÌM URL TỐI ƯU CÓ ĐẦY ĐỦ CATEGORY TRƯỚC KHI REDIRECT
                    $canonicalPath = $this->getCanonicalPathBySlug($slugForCheck, $targetLang);
                    
                    $pathSegment = $canonicalPath ?: (empty($slug) ? '' : trim($slug, '/'));
                    
                    // Giữ lại Query String
                    $queryString = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);

                    // ✅ FIX: Dùng url() ép trả về URL đầy đủ có trailing slash chuẩn (vd: https://jonathanmpham.com/en/)
                    if (empty($pathSegment)) {
                        $finalRedirectUrl = url($targetLang) . '/' . ($queryString ? '?' . $queryString : '');
                    } else {
                        $finalPath = '/' . $targetLang . '/' . rtrim($pathSegment, '/');
                        $finalRedirectUrl = url($finalPath . $trailingSlash) . ($queryString ? '?' . $queryString : '');
                    }

                    return $this->redirectWithoutCache($finalRedirectUrl);
                }

                // TRƯỜNG HỢP B: Yêu cầu ẨN ngôn ngữ mặc định (hide_default_lang = 1)
                $slugForCheck = $this->stripBasePrefixes($slug);
                $translated = apply_filters('get_translation_by_slug', $slugForCheck, null);

                if ($translated && !apply_filters('pll_is_default_language', false, $translated->lang)) {
                    $canonicalPath = $this->getCanonicalPathBySlug($slugForCheck, $translated->lang);
                    
                    $pathSegment = $canonicalPath ?: trim($slug, '/');
                    $finalRedirectUrl = '/' . $translated->lang . '/' . $pathSegment . $trailingSlash;

                    return $this->redirectWithoutCache($finalRedirectUrl);
                }

            } else {
                // Nếu ẩn ngôn ngữ mặc định, nhưng gõ nhầm prefix (vd: /vi) -> Về hẳn /
                if ($hideDefaultLang && apply_filters('pll_is_default_language', false, $lang)) {
                    $pathSegment = empty($slug) ? '' : trim($slug, '/');
                    return $this->redirectWithoutCache('/' . $pathSegment . ($pathSegment ? $trailingSlash : ''));
                }
            }
        }
        
        // Trang tìm kiếm
        if ($request->has('s')) {
            return app(SearchController::class)->index($request);
        }
        
        // ✅ Trang chủ
        if (empty($slug)) {
            if (get_option('show_on_front') === 'page') {
                $pageId = get_option('page_on_front');
                $page = apply_filters('get_front_page_translation', $pageId, $lang);

                if (is_numeric($page)) $page = PageModel::find($page);

                if ($page) return app(PageController::class)->show($page->slug, $slug);
                abort(404);
            }
            abort(404);
        }

        // Nếu cấu hình gỡ base đang bật, chặn /category/
        $isStripCategoryActive = get_option('strip_category_base_active') == 1;
        $postCategoryBase = get_option('category_base') ?: 'category';

        if (($isStripCategoryActive || empty($postCategoryBase)) && str_starts_with($slug, $postCategoryBase . '/')) {
            abort(404);
        }

        // Plugin resolve trước (CHỈ giữ lại page, post, post_category thuộc Core)
        foreach (['page', 'post', 'post_category', 'post_tag'] as $type) {
            if (has_filter('pll_resolve_slug')) {
                if ($real = apply_filters('pll_resolve_slug', $slug, $type, $lang)) {
                    switch ($type) {
                        case 'page':
                            return app(PageController::class)->show($real, $slug);
                        case 'post':
                            return app(PostController::class)->show($real);
                        case 'post_category':
                            return app(PostCategoryController::class)->show($real);
                        case 'post_tag':
                            return app(PostTagController::class)->show($real);
                    }
                }
            }
        }

        $resolvedResponse = apply_filters('frontend_router_pll_resolve', null, $slug, $lang);
        if ($resolvedResponse) {
            return $resolvedResponse;
        }
        
        // ===== Fallback nếu Polylang tắt =====
        $postBase   = get_option('post_slug');                                  
        $postCategoryBase = get_option('category_base') ?: 'category';
        $postTagBase = get_option('tag_base') ?: 'tag'; 

        // 1. Page
        $page = PageModel::where('slug', $slug)->first();
        if ($page) return app(PageController::class)->show($page->slug, $slug);

        // 2. Post Single
        $structure = get_option('permalink_structure', '/%postname%/');

        $slugWithoutBase = $slug;
        if ($postBase && str_starts_with($slug, $postBase.'/')) {
            $slugWithoutBase = substr($slug, strlen($postBase) + 1);
        }

        $segments = explode('/', trim($slugWithoutBase, '/'));
        $lastSegment = end($segments);

        $post = null;

        if (!empty($lastSegment)) {
            if (str_ends_with(trim($structure, '/'), '%post_id%')) {
                if (is_numeric($lastSegment)) {
                    $post = PostModel::find($lastSegment);
                }
            } else {
                $post = PostModel::where('slug', $lastSegment)->first();
            }
        }

        if ($post) {
            return app(PostController::class)->show($post->slug, $slug);
        }

        // 3. Post category
        if ($isStripCategoryActive || empty($postCategoryBase)) {
            if ($postCategory = PostCategoryModel::where('slug', $slug)->first()) {
                return app(PostCategoryController::class)->show($postCategory->slug);
            }
        } else {
            if (str_starts_with($slug, $postCategoryBase.'/')) {
                $slugWithoutBaseCat = substr($slug, strlen($postCategoryBase)+1);
                if ($postCategory = PostCategoryModel::where('slug', $slugWithoutBaseCat)->first()) {
                    return app(PostCategoryController::class)->show($postCategory->slug);
                }
            }
        }

        // 4. Tag
        if (str_starts_with($slug, $postTagBase.'/')) {
            $slugWithoutBaseTag = substr($slug, strlen($postTagBase) + 1);
            if ($tag = TagModel::where('slug', $slugWithoutBaseTag)->first()) {
                return app(PostTagController::class)->show($tag->slug);
            }
        }

        $response = apply_filters('frontend_router_fallback', null, $slug);
        if ($response) {
            return $response; 
        }

        abort(404);
    }

    // Hàm helper hỗ trợ Redirect 301 không dính Browser Cache vĩnh viễn
    private function redirectWithoutCache($url)
    {
        return redirect($url, 301)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    /**
     * 🔥 HÀM TÌM ĐƯỜNG DẪN CHUẨN: Lấy chính xác Primary Category hoặc đúng loại Post/Category/Page
     */
    private function getCanonicalPathBySlug($slug, $lang)
    {
        $slugForCheck = $this->stripBasePrefixes($slug);
        $translated = apply_filters('get_translation_by_slug', $slugForCheck, null);

        if ($translated) {
            // 1. Nếu là Chuyên mục bài viết (Category)
            if ($translated->object_type === 'post_category') {
                $category = PostCategoryModel::find($translated->object_id);
                if ($category) {
                    $isStripCategoryActive = get_option('strip_category_base_active') == 1;
                    $postCategoryBase = get_option('category_base') ?: 'category';
                    
                    // Trả về đúng cấu trúc có hoặc không có category base tùy cấu hình
                    return $isStripCategoryActive ? $category->slug : ($postCategoryBase . '/' . $category->slug);
                }
            } 
            // 2. Nếu là Trang tĩnh (Page)
            elseif ($translated->object_type === 'page') {
                $page = PageModel::find($translated->object_id);
                return $page ? $page->slug : null;
            } 
            // 3. Nếu là Bài viết (Post)
            elseif ($translated->object_type === 'post') {
                $post = PostModel::find($translated->object_id);
                if ($post) {
                    $category = $post->categories()->wherePivot('is_primary', 1)->first()
                        ?? $post->categories()->whereNotNull('parent_id')->first()
                        ?? $post->categories()->first();

                    if ($category) {
                        return $category->slug . '/' . $post->slug;
                    }
                    return $post->slug;
                }
            }
        }

        // Fallback cũ nếu không tìm thấy qua translation
        $segments = explode('/', trim($slug, '/'));
        $lastSegment = end($segments);

        $post = PostModel::where('slug', $lastSegment)->first();
        if ($post) {
            $category = $post->categories()->wherePivot('is_primary', 1)->first()
                ?? $post->categories()->whereNotNull('parent_id')->first()
                ?? $post->categories()->first();

            if ($category) {
                return $category->slug . '/' . $post->slug;
            }
            return $post->slug;
        }

        return null;
    }

    private function stripBasePrefixes($slugForCheck)
    {
        if (empty($slugForCheck)) return $slugForCheck;

        $postBase = get_option('post_slug');
        $productBase = get_option('product_slug');
        $postCategoryBase = get_option('category_base') ?: 'category';
        $productCategoryBase = get_option('product_category_base') ?: 'product-category';
        $postTagBase = get_option('tag_base') ?: 'tag'; 

        if ($postBase && str_starts_with($slugForCheck, $postBase.'/')) {
            $slugForCheck = substr($slugForCheck, strlen($postBase) + 1);
        } elseif ($productBase && str_starts_with($slugForCheck, $productBase.'/')) {
            $slugForCheck = substr($slugForCheck, strlen($productBase) + 1);
        } elseif ($postCategoryBase && str_starts_with($slugForCheck, $postCategoryBase.'/')) {
            $slugForCheck = substr($slugForCheck, strlen($postCategoryBase) + 1);
        } elseif ($productCategoryBase && str_starts_with($slugForCheck, $productCategoryBase.'/')) {
            $slugForCheck = substr($slugForCheck, strlen($productCategoryBase) + 1);
        } elseif ($postTagBase && str_starts_with($slugForCheck, $postTagBase.'/')) {
            $slugForCheck = substr($slugForCheck, strlen($postTagBase) + 1);
        }

        return $slugForCheck;
    }
}