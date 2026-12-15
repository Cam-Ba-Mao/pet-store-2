<?php
namespace BmContent\Plugins\BmLang\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB; // 🔥 Thêm Facade DB để truy vấn bảng dịch thuật
use Carbon\Carbon;

class SetFrontendLocaleMiddleware
{
    public function handle($request, Closure $next)
    {
        $path = $request->path();
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // 🔥 BỔ SUNG: Chặn luôn thư mục uploads và đuôi file bị gõ sai kiểu .png2
        $isUploadFolder = str_starts_with($path, 'uploads/');
        $hasInvalidImageExt = preg_match('/\.(png|jpe?g|gif|webp|svg|ico)[a-z0-9]+$/i', $path);

        if (
            (!empty($extension) && in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'css', 'js', 'pdf', 'zip'])) 
            || $isUploadFolder 
            || $hasInvalidImageExt
        ) {
            abort(404);
        }

        $firstSegment = $request->segment(1);

        // Lấy dữ liệu tổng hợp từ 1 key cache duy nhất
        $pllData = pll_get_languages_data();

        $defaultLang = $pllData['default_code'];
        $otherLangCodes = $pllData['other_codes'];

        // Nếu segment đầu tiên nằm trong danh sách ngôn ngữ phụ
        if (in_array($firstSegment, $otherLangCodes)) {
            $lang = $firstSegment;
        } else {
            $lang = $defaultLang;
        }

        App::setLocale($lang);
        session(['frontend_locale' => $lang]);
        Carbon::setLocale($lang);

        return $next($request);
    }
}