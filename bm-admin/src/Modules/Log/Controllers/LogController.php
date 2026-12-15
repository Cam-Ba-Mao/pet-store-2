<?php
namespace BmAdmin\Modules\Log\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class LogController extends BaseController
{
    function index(Request $request) {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'action', 'date_from', 'date_to', 'keyword', 'search', 'orderby', 'order'])) {
            return $redirect;
        }
        
        $query = DB::table('bm_admin_logs');

        // Lọc theo ngày
        if ($request->filled('date_from')) {
            $from = Carbon::createFromFormat('d/m/Y', $request->date_from)->startOfDay();
            $query->where('created_at', '>=', $from);
        }

        if ($request->filled('date_to')) {
            $to = Carbon::createFromFormat('d/m/Y', $request->date_to)->endOfDay();
            $query->where('created_at', '<=', $to);
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $query->orderBy($request->input('orderby'), $request->input('order'));
        }

        // Lọc theo từ khóa
        if ($request->filled('keyword') && $request->filled('search')) {
            $keyword = $request->keyword;
            switch ($request->search) {
                case 'action':
                    $query->where('action', 'like', "%{$keyword}%");
                    break;
                case 'cat':
                    $query->where('page', 'like', "%{$keyword}%");
                    break;
                case 'pid':
                    $query->where('name_id', 'like', "%{$keyword}%");
                    break;
                case 'ip':
                    $query->where('ip_address', 'like', "%{$keyword}%");
                    break;
            }
        }

        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if($action == 'search') {
                return redirect(admin_url(TAXONOMY, 'index', ['keyword' => $request->keyword]));
            }

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'delete':
                            $this->performDelete($id);
                            $notification = 'Đã xóa log thành công';
                            break;
                        default:
                            return redirect(admin_url(TAXONOMY))->with('error', 'Hành động không hợp lệ');
                    }
                }
                return redirect(admin_url(TAXONOMY))->with('success', $notification);
            } else {
                return redirect(admin_url(TAXONOMY))->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }

        $data = $query->orderByDesc('created_at')->paginate(50)->appends($request->query());

        \BmAdmin\Modules\Log\Classes\LogTableHook::init();

        return view('log::index', compact('data'));
    }

    protected function performDelete($id)
    {
        $exists = DB::table('bm_admin_logs')->where('id', $id)->exists();
        if ($exists) {
            DB::table('bm_admin_logs')->where('id', $id)->delete();
        }
    }

    public function delete($id)
    {
        $this->performDelete($id);
        return redirect(admin_url(TAXONOMY))->with('success', 'Đã xóa log');
    }
}