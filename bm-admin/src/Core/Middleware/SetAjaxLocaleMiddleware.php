<?php 
namespace BmAdmin\Core\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Support\Facades\App;
use Carbon\Carbon;

class SetAjaxLocaleMiddleware
{
    public function handle($request, Closure $next)
    {
        // Ưu tiên admin (đã đăng nhập)
        if (session()->has('user_id')) {
            $locale = session('admin_locale')
                ?? get_option('bm_lang_admin')
                ?? config('app.locale');
        } 
        // Frontend
        else {
            $locale = session('frontend_locale')
                ?? config('app.locale');
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
