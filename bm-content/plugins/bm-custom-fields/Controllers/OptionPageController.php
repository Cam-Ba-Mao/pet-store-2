<?php 
namespace BmContent\Plugins\BmCustomFields\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OptionPageController extends Controller
{
    public function show($slug)
    {
        $fieldType = 'option_page/' . $slug;

        $group = DB::table('bm_cf_groups')
            ->where('field_type', $fieldType)
            ->where('status', 1)
            ->first();

        if (!$group) {
            return "Chưa cấu hình các field cho Option Page slug: " . $slug;
        }

        $fields = json_decode($group->fields, true) ?: [];

        // 🌟 ĐỒNG NHẤT: Lấy toàn bộ JSON từ bảng bm_cf_data
        $dataRow = DB::table('bm_cf_data')
            ->where('object_type', $fieldType)
            ->first();

        $currentData = [];
        if ($dataRow && !empty($dataRow->field_data)) {
            $currentData = json_decode($dataRow->field_data, true) ?: [];
        }

        // View nhận mảng dữ liệu gộp JSON tương tự như Page/Post
        return view('bm-custom-fields::admin.option_page_form', compact('group', 'fields', 'currentData', 'slug'));
    }

    public function save(Request $request, $slug)
    {
        $fieldType = 'option_page/' . $slug;
        
        $group = DB::table('bm_cf_groups')->where('field_type', $fieldType)->where('status', 1)->first();
        if (!$group) return redirect()->back()->withErrors('Không tìm thấy nhóm cấu hình.');

        // Lấy mảng fields submit lên (Ví dụ cấu trúc form name: fields[key_name])
        $inputData = $request->input('fields', []); 

        // 🌟 ĐỒNG NHẤT: Dùng lại logic chuẩn hóa y hệt bên Admin class của bạn
        if (function_exists('normalize_fields_recursive')) {
            $inputData = normalize_fields_recursive($inputData);
        } else {
            foreach ($inputData as $key => $val) {
                if (is_array($val)) {
                    $inputData[$key] = array_values($val);
                }
            }
        }

        $jsonString = json_encode($inputData, JSON_UNESCAPED_UNICODE);

        // Tiến hành Update hoặc Insert vào bm_cf_data
        $existing = DB::table('bm_cf_data')
            ->where('object_type', $fieldType)
            ->first();

        if (!$existing) {
            DB::table('bm_cf_data')->insert([
                'object_id'   => $group->id, // Định danh theo ID của group cấu hình này
                'object_type' => $fieldType,
                'field_data'  => $jsonString,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        } elseif ($existing->field_data !== $jsonString) {
            DB::table('bm_cf_data')
                ->where('id', $existing->id)
                ->update([
                    'field_data' => $jsonString,
                    'updated_at' => now(),
                ]);
        }

        return redirect()->back()->with('success', 'Đã lưu cấu hình Option Page thành công.');
    }
}