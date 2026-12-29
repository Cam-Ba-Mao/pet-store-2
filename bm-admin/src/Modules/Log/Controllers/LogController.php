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
    const SORTABLE = ['username', 'page', 'action', 'name_id', 'ip_address', 'created_at'];
    const KEEP_DAYS = 30;

    /** Dòng mới hơn mốc này không ai xóa được, để người vừa thao tác không xóa được dấu vết của mình */
    public static function deletableBefore(): Carbon
    {
        return now()->subDays(max(0, (int) apply_filters('bm_log_keep_days', self::KEEP_DAYS)));
    }

    function index(Request $request) {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'action', 'date_from', 'date_to', 'keyword', 'search', 'orderby', 'order'])) {
            return $redirect;
        }
        
        $query = DB::table('bm_admin_logs');

        // Lọc theo ngày
        if ($request->filled('date_from')) {
            $from = rescue(fn () => Carbon::createFromFormat('d/m/Y', $request->date_from)->startOfDay(), null, false);
            if ($from) $query->where('created_at', '>=', $from);
        }

        if ($request->filled('date_to')) {
            $to = rescue(fn () => Carbon::createFromFormat('d/m/Y', $request->date_to)->endOfDay(), null, false);
            if ($to) $query->where('created_at', '<=', $to);
        }

        if (in_array($request->input('orderby'), self::SORTABLE, true)) {
            $query->orderBy($request->input('orderby'), $request->input('order') === 'asc' ? 'asc' : 'desc');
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

            if($action == 'search') {
                return redirect(admin_url(TAXONOMY, 'index', ['keyword' => $request->keyword]));
            }

            if (is_array($request->ids)) {
                if ($action !== 'delete') {
                    return redirect(admin_url(TAXONOMY))->with('error', 'Hành động không hợp lệ');
                }

                return $this->deleteAndRedirect($request->ids);
            } else {
                return redirect(admin_url(TAXONOMY))->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }

        $data = $query->orderByDesc('created_at')->paginate(50)->appends($request->query());

        \BmAdmin\Modules\Log\Classes\LogTableHook::init();

        return view('log::index', compact('data'));
    }

    protected function deleteAndRedirect(array $ids)
    {
        $ids = array_filter($ids, 'is_numeric');
        $deleted = DB::table('bm_admin_logs')->whereIn('id', $ids)->where('created_at', '<', self::deletableBefore())->delete();

        if ($deleted) log_admin_action("delete ({$deleted})", null, 'log');

        return redirect(admin_url(TAXONOMY))->with(...($deleted
            ? ['success', "Đã xóa {$deleted} dòng nhật ký."]
            : ['error', 'Chỉ xóa được nhật ký cũ hơn ' . (int) apply_filters('bm_log_keep_days', self::KEEP_DAYS) . ' ngày.']));
    }

    public function delete($id)
    {
        return $this->deleteAndRedirect([$id]);
    }
}