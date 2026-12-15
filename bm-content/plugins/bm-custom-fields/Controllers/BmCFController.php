<?php
namespace BmContent\Plugins\BmCustomFields\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BmCFController extends Controller
{
    public function index(Request $request)
    {
        // 1. Xử lý xóa hàng loạt (Bulk Delete)
        if ($request->isMethod('post')) {
            $ids = $request->input('ids', []);
            $action = $request->input('action');

            if ($action === 'delete' && !empty($ids)) {
                DB::table('bm_cf_groups')->whereIn('id', $ids)->delete();
                return redirect(admin_url(SCREEN_ID))->with('success', 'Đã xóa các nhóm cấu hình đã chọn.');
            }
        }

        // 2. Lấy dữ liệu (Sửa phần này để lấy chính xác từ bảng mới)
        $acfItems = DB::table('bm_cf_groups')
            ->select('id', 'title', 'field_type', 'fields', 'status', 'updated_at') // 🌟 Phải select rõ ràng cột title
            ->orderByDesc('updated_at')
            ->paginate(20);

        \BmContent\Plugins\BmCustomFields\Classes\ACFTableHook::init();

        return view('bm-custom-fields::admin.index', compact('acfItems'));
    }

    public function create()
    {   
        // Load danh sách các giao diện template đang có của hệ thống
        $templates = bm_get_available_templates();

        return view('bm-custom-fields::admin.create', compact('templates'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'template' => 'required|string|max:255', // Template không nên để trống
            'fields' => 'nullable|array',
            'fields.*.label' => 'required|string|max:255',
            'fields.*.key' => 'required|string|max:255',
            'fields.*.type' => 'required|string|max:50',
            'fields.*.placement' => 'nullable|string|in:top,left',
        ]);

        $fieldsConfig = array_values($request->input('fields', []));

        DB::table('bm_cf_groups')->insert([
            'title'      => $request->title,
            'field_type' => $request->template, // Lưu tên template (Ví dụ: page-templates/about)
            'fields' => json_encode($fieldsConfig, JSON_UNESCAPED_UNICODE),
            'status'     => (int) $request->input('status', 1),
            'author_id'  => session('user_id') ?? 1, // Fallback về 1 nếu chưa có session
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return redirect(admin_url(PAGENOW))->with('success', 'Tạo nhóm cấu hình Layout thành công.');
    }

    public function edit($id)
    {
        // Tìm cấu hình trong bảng mới bm_cf_groups
        $acf = DB::table('bm_cf_groups')->where('id', $id)->firstOrFail();

        // Load danh sách template hệ thống
        $templates = bm_get_available_templates();
        $savedFields = json_decode($acf->fields, true) ?: [];

        return view('bm-custom-fields::admin.edit', compact('acf', 'templates', 'savedFields'));
    }
    
    public function update(Request $request, $id) 
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'template' => 'required|string|max:255',
            'fields' => 'nullable|array',
            'fields.*.label' => 'required|string|max:255',
            'fields.*.key' => 'required|string|max:255',
            'fields.*.type' => 'required|string|max:50',
            'fields.*.placement' => 'nullable|string|in:top,left',
        ]);

        $acf = DB::table('bm_cf_groups')->where('id', $id)->first();

        if (!$acf) {
            return redirect(admin_url(SCREEN_ID))->withErrors('Không tìm thấy nhóm cấu hình.');
        }

        $fieldsConfig = array_values($request->input('fields', []));

        DB::table('bm_cf_groups')->where('id', $id)->update([
            'title'      => $request->title,
            'field_type' => $request->template,
            'fields' => json_encode($fieldsConfig, JSON_UNESCAPED_UNICODE),
            'status'     => (int) $request->input('status', 1),
            'updated_at' => now(),
        ]);

        return redirect(admin_url(PAGENOW, 'edit', $id))->with('success', 'Cập nhật cấu hình Layout thành công.');
    }

    public function delete($id)
    {
        $deleted = DB::table('bm_cf_groups')->where('id', $id)->delete();

        if ($deleted) {
            return redirect(admin_url(PAGENOW))->with('success', 'Đã xóa nhóm cấu hình thành công.');
        }

        return redirect(admin_url(PAGENOW))->withErrors('Không thể xóa. Bản ghi không tồn tại.');
    }
}
