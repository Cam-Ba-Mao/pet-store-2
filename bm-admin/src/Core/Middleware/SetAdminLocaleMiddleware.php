<?php 
namespace BmAdmin\Core\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Support\Facades\App;

class SetAdminLocaleMiddleware
{
    public function handle($request, Closure $next)
    {
        $userId = session('user_id');
        $locale = null;

        if ($userId) {
            $userLocale = get_user_meta($userId, 'locale');

            // Nếu user set là "site-default" hoặc chưa có meta thì fallback
            if (!$userLocale || $userLocale === 'site-default') {
                $locale = get_option('bm_lang_admin') ?? config('app.locale');
            } else {
                $locale = $userLocale;
            }
        } else {
            // Trường hợp chưa đăng nhập
            $locale = get_option('bm_lang_admin') ?? config('app.locale');
        }

        session(['admin_locale' => $locale]);
        App::setLocale($locale);

        return $next($request);
    }

}
