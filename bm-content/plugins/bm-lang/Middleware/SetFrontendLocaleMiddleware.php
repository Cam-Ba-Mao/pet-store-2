<?php
namespace BmContent\Plugins\BmLang\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Support\Facades\App;
use Carbon\Carbon;

class SetFrontendLocaleMiddleware
{
    public function handle($request, Closure $next)
    {
        $path = $request->path();

        // File tĩnh không tồn tại (kể cả đuôi ảnh gõ sai kiểu .png2) thì trả 404 ngay, không đi vào router
        if (
            str_starts_with($path, 'uploads/')
            || preg_match('/\.(?:css|js|pdf|zip|(?:png|jpe?g|gif|webp|svg|ico)[a-z0-9]*)$/i', $path)
        ) {
            abort(404);
        }

        $languages = pll_get_languages_data();
        $segment   = $request->segment(1);
        $lang      = in_array($segment, $languages['other_codes'], true) ? $segment : $languages['default_code'];

        App::setLocale($lang);
        session(['frontend_locale' => $lang]);
        Carbon::setLocale($lang);

        return $next($request);
    }
}