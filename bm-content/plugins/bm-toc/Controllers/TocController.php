<?php
namespace BmContent\Plugins\BmToc\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;

class TocController extends BaseController
{
    public function index(Request $request)
    {
        // 1. Nếu là POST request (Lưu cấu hình)
        if ($request->isMethod('post')) {
            $data = $request->except(['_token', 'submitted']);

            // Mảng các key checkbox để gán giá trị mặc định nếu không được tích chọn
            $defaultCheckboxes = [
                'bm_toc_show_heading_text' => 0,
            ];

            // Gán 0 cho checkbox không được check
            foreach ($defaultCheckboxes as $cbKey => $defaultValue) {
                if (!isset($data[$cbKey])) {
                    $data[$cbKey] = $defaultValue;
                }
            }

            // Mảng các field dạng mảng (checkbox group)
            $arrayFields = ['bm_toc_posttypes', 'bm_toc_headings'];
            foreach ($arrayFields as $field) {
                if (!isset($data[$field])) {
                    $data[$field] = [];
                }
            }

            // Đã có Casts trong Model nên truyền trực tiếp mảng vào update_option()
            foreach ($data as $key => $value) {
                update_option($key, $value);
            }

            return redirect()->back()->with('success', 'Cập nhật cấu hình BM Toc thành công!');
        }

        // 2. Nếu là GET request (Đọc cấu hình ra View)
        $options = [
            'posttypes'         => get_option('bm_toc_posttypes', []),
            'show_heading_text' => get_option('bm_toc_show_heading_text', 1),
            'heading_text'      => get_option('bm_toc_heading_text', 'Mục lục'),
            'start'             => get_option('bm_toc_start', 2),
            'position'          => get_option('bm_toc_position', 'top'),
            'headings'          => get_option('bm_toc_headings', [2, 3]),
            'counter'           => get_option('bm_toc_counter', 'decimal'),
            'textcolor'         => get_option('bm_toc_textcolor', '333333'),
            'bgcolor'           => get_option('bm_toc_bgcolor', 'f3f6f9'),
            'bdcolor'           => get_option('bm_toc_bdcolor', 'dddddd'),
        ];

        return view('bm-toc::index', compact('options'));
    }
}