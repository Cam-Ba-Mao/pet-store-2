<?php
namespace BmAdmin\Core\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Routing\Controller as LaravelController;
use Illuminate\Http\Request;

class AjaxController extends LaravelController
{
    public function index(Request $request)
    {   
        $action = $request->input('action');

        if (!$action) {
            return response()->json([
                'error' => 'Missing action',
            ], 400); // <- trả về HTTP 400
        }

        // logger([
        //     'is_admin' => session()->has('user_id'),
        //     'locale' => app()->getLocale(),
        // ]);

        // Chạy các Hook Ajax
        $response = do_action('bm_ajax_' . $action, $request);
        
        if ($response instanceof \Illuminate\Http\Response || $response instanceof \Illuminate\Http\JsonResponse) {
            return $response;
        }

        return response()->json([
            'status' => "Hệ thống đã nhận action '{$action}' nhưng chưa có cấu hình xử lý hook."
        ], 404); // Trả về mã lỗi 404 để dễ nhận biết trong tab Network
    }
}
