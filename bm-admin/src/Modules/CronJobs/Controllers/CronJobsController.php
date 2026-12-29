<?php
namespace BmAdmin\Modules\CronJobs\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\CronJobs\Models\CronJobsModel;

class CronJobsController extends BaseController
{
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'status', 'action', 'doaction', 'doaction2'])) {
            return $redirect;
        }

        $query = CronJobsModel::query();

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('hook', 'like', "%{$keyword}%")
                  ->orWhere('plugin', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $query->orderBy($request->input('orderby'), $request->input('order'));
        } else {
            $query->orderBy('id', 'desc');
        }

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        $data = $query->paginate(20)->appends($request->query());

        \BmAdmin\Modules\CronJobs\Classes\CronJobsTableHook::init();

        return view('cronjobs::index', compact('data'));
    }

    public function action(Request $request, $action = null, $id = null)
    {
        $cron = CronJobsModel::find($id);

        if (!$cron) {
            return redirect(admin_url(TAXONOMY))->with('error', 'Cron Job không tồn tại!');
        }

        switch ($action) {
            case 'toggle':
                $newStatus = $cron->status === 'active' ? 'paused' : 'active';
                $cron->update(['status' => $newStatus]);
                return redirect(admin_url(TAXONOMY))->with('success', 'Đã cập nhật trạng thái tác vụ!');

            case 'updateSchedule':
                $scheduleValue = $request->input('schedule');
                if ($scheduleValue && array_key_exists($scheduleValue, CronJobsModel::$schedules)) {
                    $cron->updateSchedule($scheduleValue);
                    return redirect(admin_url(TAXONOMY))->with('success', 'Đã cập nhật chu kỳ thực thi!');
                }
                return redirect(admin_url(TAXONOMY))->with('error', 'Cập nhật thất bại hoặc giá trị không hợp lệ!');
            
            case 'updateNextRun':
                $nextRunValue = $request->input('next_run');
                if ($nextRunValue && $cron->updateNextRun($nextRunValue)) {
                    return redirect(admin_url(TAXONOMY))->with('success', 'Đã cập nhật thời gian chạy tiếp theo!');
                }
                return redirect(admin_url(TAXONOMY))->with('error', 'Cập nhật thời gian chạy thất bại hoặc định dạng không hợp lệ!');

            case 'run_now':
                if (!$cron->execute()) {
                    return redirect(admin_url(TAXONOMY))->with('error', "Tác vụ [{$cron->title}] bị lỗi hoặc đang chạy. Xem chi tiết trong log.");
                }
                return redirect(admin_url(TAXONOMY))->with('success', "Đã thực thi tác vụ [{$cron->title}] thành công!");

            case 'delete':
                $title = $cron->title;
                $cron->delete();
                return redirect(admin_url(TAXONOMY))->with('success', "Đã xoá tác vụ [{$title}] thành công!");

            default:
                return redirect(admin_url(TAXONOMY))->with('error', 'Thao tác không hợp lệ!');
        }
    }

    public function updateSchedule(Request $request, $id)
    {
        $cron = CronJobsModel::find($id);
        if ($cron && $request->filled('schedule')) {
            $cron->updateSchedule($request->input('schedule'));
            return redirect(admin_url(TAXONOMY))->with('success', 'Đã cập nhật chu kỳ thực thi!');
        }

        return redirect(admin_url(TAXONOMY))->with('error', 'Cập nhật thất bại!');
    }

    protected function bulkAction(Request $request)
    {
        $action = $request->input('doaction') ?: $request->input('doaction2');

        if (!empty($action) && is_array($request->ids)) {
            $ids = $request->ids;

            switch ($action) {
                case 'active':
                    CronJobsModel::whereIn('id', $ids)->update(['status' => 'active']);
                    return redirect(admin_url(TAXONOMY))->with('success', 'Đã kích hoạt các tác vụ được chọn.');

                case 'paused':
                    CronJobsModel::whereIn('id', $ids)->update(['status' => 'paused']);
                    return redirect(admin_url(TAXONOMY))->with('success', 'Đã tạm dừng các tác vụ được chọn.');

                case 'run_now':
                    $crons = CronJobsModel::whereIn('id', $ids)->get();
                    $failed = 0;
                    foreach ($crons as $cron) {
                        $failed += $cron->execute() ? 0 : 1;
                    }
                    if ($failed) {
                        return redirect(admin_url(TAXONOMY))->with('error', "Có {$failed} tác vụ bị lỗi hoặc đang chạy. Xem chi tiết trong log.");
                    }
                    return redirect(admin_url(TAXONOMY))->with('success', 'Đã thực thi các tác vụ được chọn.');

                case 'delete':
                    CronJobsModel::destroy($ids);
                    return redirect(admin_url(TAXONOMY))->with('success', 'Đã xoá các tác vụ được chọn.');

                default:
                    return redirect(admin_url(TAXONOMY))->with('error', 'Hành động không hợp lệ.');
            }
        }
    }
}