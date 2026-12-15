<?php
namespace BmAdmin\Client\Middleware;

use Closure;
use Illuminate\Http\Request;
use BmAdmin\Modules\Post\Models\PostModel;

class RedirectWwwToNonWww
{
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();

        if (str_starts_with($host, 'www.')) {
            $nonWwwHost = substr($host, 4);
            $path = $request->getPathInfo();
            $queryString = $request->getQueryString();

            // Lấy cấu hình permalink
            $structure = get_option('permalink_structure', '/%postname%/');
            $shouldHaveTrailingSlash = str_ends_with(rtrim($structure, ' '), '/');
            $trailingSlash = $shouldHaveTrailingSlash ? '/' : '';

            $cleanPath = trim($path, '/');
            
            // Xử lý tìm Canonical Path nếu là bài viết
            if (!empty($cleanPath) && !pathinfo($cleanPath, PATHINFO_EXTENSION)) {
                $segments = explode('/', $cleanPath);
                $lastSegment = end($segments);
                
                $post = PostModel::where('slug', $lastSegment)->first();
                if ($post) {
                    $category = $post->categories()->wherePivot('is_primary', 1)->first() 
                             ?: $post->categories()->whereNotNull('parent_id')->first() 
                             ?: $post->categories()->first();
                    
                    $hideDefaultLang = get_option('hide_default_lang') == 1;
                    $defaultLang = app()->getLocale() ?: 'vi';
                    
                    $langPrefix = !$hideDefaultLang ? '/' . $defaultLang : '';
                    $categoryPath = $category ? '/' . $category->slug : '';
                    
                    $path = $langPrefix . $categoryPath . '/' . $post->slug;
                }
            }

            // Đảm bảo có trailing slash chuẩn
            if ($shouldHaveTrailingSlash && !str_ends_with($path, '/') && !pathinfo($path, PATHINFO_EXTENSION)) {
                $path .= '/';
            }

            $redirectUrl = $request->getScheme() . '://' . $nonWwwHost . $path . ($queryString ? '?' . $queryString : '');

            return redirect()->to($redirectUrl, 301)
                ->header('X-BM-No-Cache', '1');
        }

        return $next($request);
    }
}