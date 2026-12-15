<?php
namespace BmContent\Plugins\BmOptimize\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class OptimizeController extends Controller
{
    public function index()
    {
        return view('optimize::index');;
    }

    public function minify(Request $request) {
        $settings = $request->input();
        $settings = array_diff_key($settings, array('_token' => true, 'submitted' => true));

        if(!$request->has('bm_optimaze_minify_enable')) {
            $settings['bm_optimaze_minify_enable'] = 0;
        }

        // Cập nhật các option
        foreach ($settings as $key => $value) {            
            update_option($key, $value);
        }

        return redirect()->back()->with('success', 'Cập nhật thành công!');
    }

    public function cache(Request $request)
    {
        if ($request->isMethod('post')) {

            $settings = $request->except(['_token', 'submitted']);

            // Checkbox không gửi khi unchecked
            $settings['bm_optimaze_cache_enable'] = $request->has('bm_optimaze_cache_enable') ? 1 : 0;

            // Lưu option
            foreach ($settings as $key => $value) {
                update_option($key, $value);
            }

            // Nếu tắt cache → xóa cache luôn
            if ($settings['bm_optimaze_cache_enable'] == 0) {
                bm_clear_page_cache();
            }

            return redirect()->back()->with('success', 'Đã cập nhật cấu hình cache!');
        }

        // GET request
        return view('optimize::cache', [
            'compressionEnabled' => bm_is_compression_enabled(),
            'browserCacheEnabled'=> bm_browser_cache_enabled(),
            'pageCacheEnabled'   => bm_page_cache_enabled(),
        ]);
    }

    public function clearCache()
    {
        bm_clear_page_cache();
        return back()->with('success', 'Đã xóa toàn bộ page cache');
    }

    public function images(Request $request)
    {
        if ($request->isMethod('post')) {
            $settings = $request->except(['_token', 'submitted']);

            // Checkbox không gửi key khi unchecked -> Cần gán giá trị mặc định 0
            $settings['bm_optimaze_enable_webp'] = $request->has('bm_optimaze_enable_webp') ? 1 : 0;
            $settings['bm_optimaze_resize_images'] = $request->has('bm_optimaze_resize_images') ? 1 : 0;

            // Lưu từng option vào database
            foreach ($settings as $key => $value) {
                update_option($key, $value);
            }

            return redirect()->back()->with('success', 'Đã cập nhật cấu hình hình ảnh!');
        }

        return view('optimize::images');
    }

}