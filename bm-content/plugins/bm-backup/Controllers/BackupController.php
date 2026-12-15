<?php

namespace BmContent\Plugins\BmBackup\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use BmContent\Plugins\BmBackup\Services\BackupService;
use BmAdmin\Modules\CronJobs\Models\CronJobsModel;
use BmContent\Plugins\BmBackup\Jobs\ProcessBackupJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class BackupController extends BaseController
{
    public function index(Request $request)
    {
        // Chuyển hướng các parameter POST sang GET nếu cần (giống SecurityController)
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'action', 'keyword'])) {
            return $redirect;
        }

        // Xử lý thao tác hàng loạt (Bulk Actions)
        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        // Lấy danh sách tất cả các bản sao lưu
        $allBackups = BackupService::getBackupList();

        // Lọc theo từ khóa tìm kiếm
        if ($request->filled('keyword')) {
            $keyword = mb_strtolower(trim($request->input('keyword')));
            $allBackups = array_filter($allBackups, function ($item) use ($keyword) {
                return str_contains(mb_strtolower($item->name), $keyword);
            });
        }

        // Phân trang thủ công cho danh sách mảng File (LengthAwarePaginator)
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $currentItems = array_slice($allBackups, ($currentPage - 1) * $perPage, $perPage);

        $data = new LengthAwarePaginator(
            $currentItems,
            count($allBackups),
            $perPage,
            $currentPage,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        $backups = $currentItems;

        \BmContent\Plugins\BmBackup\Classes\BackupTableHook::init();

        return view('bm-backup::index', compact('data', 'backups'));
    }

    // Hiển thị trang cấu hình
    public function settings()
    {
        // Lấy thông tin schedule trực tiếp từ bảng bm_crons
        $cron = CronJobsModel::where('hook', 'bm_backup_cron_event')->first();
        $cronSchedule = $cron ? $cron->schedule : 'disabled';

        $settings = [
            'keep_last'        => get_option('bm_backup_keep_last', 20),
            'schedule'         => $cronSchedule,
            'backup_db'        => get_option('bm_backup_include_db', 1),
            'backup_themes'    => get_option('bm_backup_include_themes', 1),
            'backup_uploads'   => get_option('bm_backup_include_uploads', 1),
            'backup_files'     => get_option('bm_backup_include_files', 1),
            'backup_full'      => get_option('bm_backup_include_full', 0),
            'cloud_driver'     => get_option('bm_backup_cloud_driver', 'none'),
            'gdrive_client_id' => get_option('bm_backup_gdrive_client_id', ''),
        ];

        return view('bm-backup::settings', compact('settings'));
    }

    // Lưu cấu hình
    public function saveSettings(Request $request)
    {
        $schedule = $request->input('schedule', 'daily');
        
        update_option('bm_backup_keep_last', (int) $request->input('keep_last', 20));
        update_option('bm_backup_include_db', $request->has('backup_db') ? 1 : 0);
        update_option('bm_backup_include_themes', $request->has('backup_themes') ? 1 : 0);
        update_option('bm_backup_include_uploads', $request->has('backup_uploads') ? 1 : 0);
        update_option('bm_backup_include_files', $request->has('backup_files') ? 1 : 0);
        update_option('bm_backup_include_full', $request->has('backup_full') ? 1 : 0);
        update_option('bm_backup_cloud_driver', $request->input('cloud_driver', 'none'));
        update_option('bm_backup_gdrive_client_id', trim($request->input('gdrive_client_id', '')));

        $hookName = 'bm_backup_cron_event';

        if ($schedule === 'disabled') {
            // Tắt -> Xóa hẳn Cron Job khỏi hệ thống
            if (function_exists('bm_unregister_cron')) {
                bm_unregister_cron($hookName);
            }
        } else {
            // 1. Đảm bảo Cron Job đã có trong hệ thống (nếu chưa có thì tạo mới)
            if (function_exists('bm_register_cron')) {
                bm_register_cron($hookName, 'Sao lưu dữ liệu tự động (Backup)', $schedule, 'bm-backup');
            }

            // 2. Cập nhật lịch chạy mới thông qua Helper
            if (function_exists('bm_update_cron_schedule')) {
                bm_update_cron_schedule($hookName, $schedule);
            }
        }

        return redirect()->back()->with('success', 'Đã cập nhật cài đặt sao lưu thành công!');
    }

    public function create()
    {
        return view('bm-backup::create');
    }

    // Tạo bản sao lưu mới
    public function store(Request $request)
    {
        $isFull = $request->has('backup_full');

        $options = [
            'backup_db'      => $isFull || $request->has('backup_db'),
            'backup_themes'  => $isFull || $request->has('backup_themes'),
            'backup_uploads' => $isFull || $request->has('backup_uploads'),
            'backup_files'   => $isFull || $request->has('backup_files'),
            'backup_full'    => $isFull,
        ];

        if (BackupService::createBackup($options)) {
            return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Đã tạo bản sao lưu mới thành công!');
        }
        return redirect()->back()->with('error', 'Khởi tạo sao lưu thất bại.');
    }

    // Tải xuống file sao lưu
    public function download($file)
    {
        $filePath = storage_path('app/backups/' . $file);
        if (file_exists($filePath)) {
            return response()->download($filePath);
        }
        return redirect()->back()->with('error', 'File sao lưu không tồn tại.');
    }

    // Phục hồi dữ liệu
    public function restore($file)
    {
        if (BackupService::restoreBackup($file)) {
            return redirect(admin_url(TAXONOMY, 'index'))
                ->with('success', 'Đã phục hồi dữ liệu từ bản sao lưu ' . e($file) . ' thành công!');
        }

        return redirect()->back()
            ->with('error', 'Khôi phục dữ liệu thất bại! Vui lòng kiểm tra log hệ thống.');
    }

    // Xóa từng file sao lưu
    public function destroy($file)
    {
        if (BackupService::deleteBackup($file)) {
            return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Xóa bản sao lưu thành công!');
        }
        return redirect()->back()->with('error', 'Không thể xóa file sao lưu.');
    }

    // Xử lý các Bulk Action
    protected function bulkAction(Request $request)
    {
        if ($request->filled('action')) {
            $action = $request->input('action');
            $files = $request->input('ids', []);

            if ($action === 'delete' && is_array($files)) {
                foreach ($files as $file) {
                    BackupService::deleteBackup($file);
                }
                return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Đã xóa các bản sao lưu đã chọn!');
            }
        }
        return null;
    }

    // 1. API Đẩy tác vụ Khôi phục (Restore) vào hàng đợi ngầm
    public function asyncRestore(Request $request)
    {
        $file = $request->input('file');
        $filePath = storage_path('app/backups/' . $file);

        if (!\Illuminate\Support\Facades\File::exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'File sao lưu không tồn tại.'
            ], 404);
        }

        $taskId = (string) Str::uuid();

        Cache::put('bm_backup_task_' . $taskId, [
            'status' => 'pending',
            'message' => 'Đang chờ phục hồi dữ liệu...'
        ], 3600);

        dispatch(new ProcessBackupJob($taskId, 'restore', [], $file));

        return response()->json([
            'success' => true,
            'task_id' => $taskId,
            'message' => 'Tiến trình khôi phục đã được khởi chạy ngầm.'
        ]);
    }

    // 2. Tải file backup .zip lên (Xử lý bất đồng bộ)
    public function import(Request $request)
    {
        $request->validate([
            'backup_file' => 'required|file|mimes:zip|max:2097152', // Hỗ trợ up tới 2GB
        ], [
            'backup_file.required' => 'Vui lòng chọn file sao lưu dạng .zip!',
            'backup_file.mimes'    => 'File tải lên phải có định dạng .zip!',
            'backup_file.max'      => 'Dung lượng file vượt quá giới hạn cấu hình!',
        ]);

        $file = $request->file('backup_file');
        $originalName = $file->getClientOriginalName();
        $tempDirectory = storage_path('app/backups/temp_upload');

        if (!\Illuminate\Support\Facades\File::exists($tempDirectory)) {
            \Illuminate\Support\Facades\File::makeDirectory($tempDirectory, 0755, true);
        }

        $filename = $originalName;
        if (\Illuminate\Support\Facades\File::exists(storage_path('app/backups/' . $filename))) {
            $extension = $file->getClientOriginalExtension();
            $nameWithoutExt = pathinfo($originalName, PATHINFO_FILENAME);
            $filename = $nameWithoutExt . '_' . date('Y-m-d_His') . '.' . $extension;
        }

        // Lưu tạm file upload
        $tempFilePath = $tempDirectory . '/' . $filename;
        $file->move($tempDirectory, $filename);

        // Khởi tạo Task Queue cho Import
        $taskId = (string) Str::uuid();

        Cache::put('bm_backup_task_' . $taskId, [
            'status' => 'pending',
            'message' => 'Đang tải file lên hệ thống...'
        ], 3600);

        dispatch(new ProcessBackupJob($taskId, 'import', [], $tempFilePath));

        return response()->json([
            'success' => true,
            'task_id' => $taskId,
            'message' => 'Đã tải file lên. Tiến trình kiểm tra file ZIP đang chạy ngầm.'
        ]);
    }

    // 2. API Kiểm tra trạng thái tiến trình (Polling từ Frontend)
    public function checkStatus(Request $request)
    {
        $taskId = $request->input('task_id');
        $statusData = Cache::get('bm_backup_task_' . $taskId, [
            'status'   => 'not_found',
            'progress' => 0,
            'message'  => 'Không tìm thấy tác vụ.'
        ]);

        return response()->json($statusData);
    }

    public function asyncStore(Request $request)
    {
        $isFull = $request->has('backup_full');

        $options = [
            'backup_db'      => $isFull || $request->has('backup_db'),
            'backup_themes'  => $isFull || $request->has('backup_themes'),
            'backup_uploads' => $isFull || $request->has('backup_uploads'),
            'backup_files'   => $isFull || $request->has('backup_files'),
            'backup_full'    => $isFull,
        ];

        $taskId = (string) Str::uuid();

        Cache::put('bm_backup_task_' . $taskId, [
            'status'   => 'pending',
            'progress' => 0,
            'message'  => 'Đang chuẩn bị sao lưu...'
        ], 3600);

        dispatch(new ProcessBackupJob($taskId, 'create', $options));

        return response()->json([
            'success' => true,
            'task_id' => $taskId,
            'message' => 'Tiến trình tạo sao lưu đã được khởi chạy.'
        ]);
    }

    public function cancelTask(Request $request)
    {
        $taskId = $request->input('task_id');
        
        if (!$taskId) {
            return response()->json(['success' => false, 'message' => 'Mã tác vụ không hợp lệ.']);
        }

        $statusKey = 'bm_backup_task_' . $taskId;
        $statusData = Cache::get($statusKey);

        if ($statusData) {
            // Đặt cờ báo trạng thái Hủy vào Cache để Job ngầm nhận diện và ngắt lệnh
            Cache::put($statusKey, [
                'status'   => 'cancelled',
                'progress' => 0,
                'message'  => 'Tiến trình đã bị người dùng hủy bỏ.'
            ], 3600);

            return response()->json([
                'success' => true,
                'message' => 'Đã gửi yêu cầu hủy tiến trình.'
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Không tìm thấy tác vụ.']);
    }
}