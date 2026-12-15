<?php
namespace BmContent\Plugins\BMHFCM\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Support\Facades\DB; // Import DB Facade
use Illuminate\Http\Request;

class BMHFCMController extends BaseController
{
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'order', 'orderby', 'action'])) {
            return $redirect;
        }

        // Xử lý Action (Bulk Update)
        if ($request->filled('action')) {
            $action = $request->input('action');
            $ids = $request->input('ids');

            if (is_array($ids) && count($ids) > 0) {
                switch ($action) {
                    case 'delete':
                        DB::table('bm_hfcm_scripts')->whereIn('id', $ids)->delete();
                        $notification = 'Đã xóa Snippet thành công';
                        break;
                    case 'active':
                        DB::table('bm_hfcm_scripts')->whereIn('id', $ids)->update(['status' => 'active']); // Giả sử cột là status hoặc is_active
                        $notification = 'Đã bật Snippet thành công';
                        break;
                    case 'inactive':
                        DB::table('bm_hfcm_scripts')->whereIn('id', $ids)->update(['status' => 'inactive']);
                        $notification = 'Đã tắt Snippet thành công';
                        break;
                    default:
                        return redirect(admin_url(TAXONOMY))->with('error', 'Hành động không hợp lệ');
                }

                return redirect(admin_url(TAXONOMY))->with('success', $notification);
            }

            return redirect(admin_url(TAXONOMY))->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
        }

        // Lấy dữ liệu hiển thị list
        // Sử dụng paginate thay vì get để kích hoạt các tính năng phân trang
        $data = DB::table('bm_hfcm_scripts')
                ->orderBy('created_at', 'desc')
                ->paginate(10); // Lấy 10 bản ghi trên mỗi trang
        
        \BmContent\Plugins\BMHFCM\Classes\HFCMTableHook::init();

        return view('bm-hfcm::index', compact('data'));
    }

    public function create()
    {
        return view('bm-hfcm::create');
    }

    public function store(Request $request)
    {
        $user = bm_get_current_user();

        // Ví dụ lưu dữ liệu bằng Query Builder
        DB::table('bm_hfcm_scripts')->insert([
            'name' => $request->input('name'),
            'snippet' => $request->input('snippet'),
            'location' => $request->input('location'),
            'status' => 'active',
            'created_by' => $user->display_name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect(admin_url(TAXONOMY))->with('success', 'Thêm Snippet thành công!');
    }

    public function edit($id)
    {        
        // Tìm bản ghi trong database
        $item = DB::table('bm_hfcm_scripts')->where('id', $id)->first();

        // Nếu không tìm thấy bản ghi
        if (!$item) {
            return redirect(admin_url(TAXONOMY))->with('error', 'Không tìm thấy snippet!');
        }

        return view('bm-hfcm::edit', compact('item'));
    }

    public function update(Request $request, $id)
    {
        $user = bm_get_current_user();

        // Xử lý trạng thái checkbox
        $status = $request->has('status') ? 'active' : 'inactive';

        DB::table('bm_hfcm_scripts')
            ->where('id', $id)
            ->update([
                'name'       => $request->input('name'),
                'snippet'    => $request->input('snippet'),
                'location'   => $request->input('location'),
                'status'     => $status,
                'updated_at' => now(),
            ]);

        return redirect(admin_url(TAXONOMY))->with('success', 'Cập nhật Snippet thành công!');
    }
    
    public function delete($id)
    {
        DB::table('bm_hfcm_scripts')->where('id', $id)->delete();
        return redirect(admin_url(TAXONOMY))->with('success', 'Snippet đã được xóa.');
    }
}