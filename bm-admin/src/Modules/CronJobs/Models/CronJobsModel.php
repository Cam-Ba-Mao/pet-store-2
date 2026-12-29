<?php
namespace BmAdmin\Modules\CronJobs\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class CronJobsModel extends Model
{
    protected $table = 'bm_crons';
    protected $primaryKey = 'id';

    protected $fillable = [
        'title',
        'hook',
        'plugin',
        'schedule',
        'interval_sec',
        'last_run',
        'next_run',
        'status',
    ];

    protected $casts = [
        'last_run' => 'datetime',
        'next_run' => 'datetime',
        'interval_sec' => 'integer',
    ];

    /**
     * Bảng ánh xạ giữa tên schedule và khoảng thời gian (giây)
     */
    public static array $schedules = [
        'every_minute' => ['name' => 'Mỗi phút', 'seconds' => 60],
        'hourly'       => ['name' => 'Mỗi giờ',  'seconds' => 3600],
        'daily'        => ['name' => 'Mỗi ngày', 'seconds' => 86400],
        'weekly'       => ['name' => 'Mỗi tuần', 'seconds' => 604800],
        'monthly'      => ['name' => 'Mỗi tháng','seconds' => 2592000],
    ];

    /**
     * Scope lọc ra các task đang kích hoạt và đến giờ chạy
     */
    public function scopeDue($query)
    {
        return $query->where('status', 'active')
                     ->where(function ($q) {
                         $q->whereNull('next_run')
                           ->orWhere('next_run', '<=', now());
                     });
    }

    /**
     * Phương thức thực thi Task. Trả về false nếu tác vụ lỗi hoặc đang chạy ở lượt khác.
     */
    public function execute(): bool
    {
        // Không cho hai lượt chạy cùng một tác vụ chồng lên nhau
        $lock = Cache::lock('bm_cron_' . $this->id, 3600);
        if (!$lock->get()) {
            return false;
        }

        try {
            // Hẹn lượt sau trước khi chạy, để tác vụ lỗi không lặp lại mỗi phút
            $now = now();
            $this->update([
                'last_run' => $now,
                'next_run' => $now->copy()->addSeconds($this->interval_sec),
            ]);

            do_action($this->hook);

            return true;
        } catch (\Throwable $e) {
            // Ghi log rồi thôi, để các tác vụ sau vẫn được chạy
            report($e);

            return false;
        } finally {
            $lock->release();
        }
    }

    /**
     * Cập nhật chu kỳ chạy mới
     */
    public function updateSchedule(string $schedule): bool
    {
        if (!isset(self::$schedules[$schedule])) {
            return false;
        }

        $intervalSec = self::$schedules[$schedule]['seconds'];

        return $this->update([
            'schedule'     => $schedule,
            'interval_sec' => $intervalSec,
            'next_run'     => now()->addSeconds($intervalSec),
        ]);
    }

    /**
     * Cập nhật thời gian chạy tiếp theo (next_run)
     */
    public function updateNextRun(string $nextRun): bool
    {
        try {
            $parsedDate = Carbon::createFromFormat('d/m/Y H:i', $nextRun);
            return $this->update([
                'next_run' => $parsedDate,
            ]);
        } catch (\Throwable $e) {
            return false;
        }
    }
}