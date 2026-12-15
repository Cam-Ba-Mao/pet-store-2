<?php
namespace BmContent\Plugins\BmOptimize\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SystemController extends Controller
{
    public function handleClearCache(Request $request)
    {
        $targetUrl = $request->query('url');
        $type = $request->query('type');

        if ($type === 'all') {
            // Xóa TOÀN BỘ cache hệ thống
            if (function_exists('bm_clear_page_cache')) {
                bm_clear_page_cache(); 
            } 
            $message = 'Đã xóa toàn bộ bộ nhớ cache thành công!';

        } elseif ($targetUrl) {
            // Chỉ xóa cache của TRANG HỆN TẠI
            if (function_exists('bm_clear_cache_by_url')) {
                bm_clear_cache_by_url($targetUrl);
            }
            $message = 'Đã xóa cache cho trang này thành công!';

        } else {
            // Mặc định fallback nếu không truyền param
            if (function_exists('bm_clear_page_cache')) {
                bm_clear_page_cache();
            }
            $message = 'Đã xóa bộ nhớ cache thành công!';
        }

        // Redirect quay lại trang người dùng vừa đứng
        return redirect()->back()->with('success', $message);
    }
}