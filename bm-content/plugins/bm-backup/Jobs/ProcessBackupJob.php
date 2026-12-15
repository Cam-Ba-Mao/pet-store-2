<?php
// BmContent/Plugins/BmBackup/Jobs/ProcessBackupJob.php
namespace BmContent\Plugins\BmBackup\Jobs;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use BmContent\Plugins\BmBackup\Services\BackupService;
use Illuminate\Support\Facades\Cache;

class ProcessBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600;

    protected string $taskId;
    protected string $type;
    protected array $options;
    protected ?string $filePath;

    public function __construct(string $taskId, string $type, array $options = [], ?string $filePath = null)
    {
        $this->taskId   = $taskId;
        $this->type     = $type;
        $this->options  = $options;
        $this->filePath = $filePath;
    }

    public function handle()
    {
        ini_set('memory_limit', '-1');
        set_time_limit(3600);

        try {
            if ($this->type === 'create') {
                Cache::put('bm_backup_task_' . $this->taskId, [
                    'status'   => 'processing',
                    'progress' => 10,
                    'message'  => 'Đang khởi tạo file sao lưu ngầm...'
                ], 3600);

                BackupService::createBackup($this->options, false, $this->taskId);

                Cache::put('bm_backup_task_' . $this->taskId, [
                    'status'   => 'completed',
                    'progress' => 100,
                    'message'  => 'Đã tạo bản sao lưu thành công!'
                ], 3600);

            } elseif ($this->type === 'import' && $this->filePath) {
                Cache::put('bm_backup_task_' . $this->taskId, [
                    'status'   => 'processing',
                    'progress' => 20,
                    'message'  => 'Đang xử lý và kiểm tra file ZIP...'
                ], 3600);

                BackupService::processImportFile($this->filePath, $this->taskId);

                Cache::put('bm_backup_task_' . $this->taskId, [
                    'status'   => 'completed',
                    'progress' => 100,
                    'message'  => 'Đã tải và kiểm tra file sao lưu thành công!'
                ], 3600);

            } elseif ($this->type === 'restore' && $this->filePath) {
                Cache::put('bm_backup_task_' . $this->taskId, [
                    'status'   => 'processing',
                    'progress' => 10,
                    'message'  => 'Đang giải nén dữ liệu...'
                ], 3600);

                $result = BackupService::restoreBackup($this->filePath, $this->taskId);

                if ($result) {
                    Cache::put('bm_backup_task_' . $this->taskId, [
                        'status'   => 'completed',
                        'progress' => 100,
                        'message'  => 'Đã phục hồi toàn bộ dữ liệu thành công!'
                    ], 3600);
                } else {
                    Cache::put('bm_backup_task_' . $this->taskId, [
                        'status'   => 'failed',
                        'progress' => 0,
                        'message'  => 'Phục hồi thất bại! Vui lòng kiểm tra log hệ thống.'
                    ], 3600);
                }
            }
        } catch (\Exception $e) {
            Cache::put('bm_backup_task_' . $this->taskId, [
                'status'   => 'failed',
                'progress' => 0,
                'message'  => 'Lỗi tiến trình: ' . $e->getMessage()
            ], 3600);
        }
    }
}