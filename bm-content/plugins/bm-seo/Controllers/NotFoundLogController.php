<?php
namespace BmContent\Plugins\BmSEO\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmContent\Plugins\BmSEO\Models\NotFoundLogModel;
use BmContent\Plugins\BmSEO\Models\RedirectModel;

class NotFoundLogController extends BaseController
{
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'action', 'keyword'])) {
            return $redirect;
        }

        $query = NotFoundLogModel::query();

        if ($request->filled('orderby') && $request->filled('order')) {
            $query->orderBy($request->input('orderby'), $request->input('order'));
        } else {
            $query->orderBy('hit_count', 'desc')->orderBy('updated_at', 'desc');
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'), '/');
            $query->where(function ($q) use ($keyword) {
                $q->where('url', 'like', '%' . $keyword . '%')
                  ->orWhere('ip_address', 'like', '%' . $keyword . '%');
            });
        }

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        $data = $query->paginate(20);
        \BmContent\Plugins\BmSEO\Classes\NotFoundLogTableHook::init();
        return view('bm-seo::logs-404.index', compact('data'));
    }

    public function delete($id)
    {
        NotFoundLogModel::destroy($id);
        return redirect(admin_url(TAXONOMY.'/logs-404'))->with('success', 'Xóa log thành công!');
    }

    public function convertToRedirect(Request $request, $id)
    {
        $log = NotFoundLogModel::findOrFail($id);

        RedirectModel::firstOrCreate(
            ['old_url' => $log->url],
            [
                'new_url'     => '/',
                'method'      => 'auto',
                'status_code' => 302,
                'is_active'   => true,
                'hit_count'   => 0,
            ]
        );

        // Xóa khỏi bảng log sau khi chuyển đổi thành công
        $log->delete();

        return redirect(admin_url(TAXONOMY, 'logs-404'))->with('success', 'Đã chuyển thành đường dẫn Redirect 301!');
    }

    protected function bulkAction($request = null)
    {
        if ($request->filled('action')) {
            $action = $request->input('action');

            // Nếu chọn Xóa tất cả log
            if ($action === 'clear_all') {
                NotFoundLogModel::truncate();
                return redirect(admin_url(TAXONOMY.'/logs-404'))->with('success', 'Đã xóa sạch tất cả log 404!');
            }

            if (is_array($request->ids)) {
                if ($action === 'delete') {
                    NotFoundLogModel::whereIn('id', $request->ids)->delete();
                    return redirect(admin_url(TAXONOMY.'/logs-404'))->with('success', 'Đã xóa các log được chọn');
                }
            } else {
                return redirect(admin_url(TAXONOMY.'/logs-404'))->with('error', 'Vui lòng chọn ít nhất một mục');
            }
        }
    }
}