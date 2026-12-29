<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Page\Models\PageModel;
use BmAdmin\Modules\Post\Models\PostModel;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Hẹn giờ đăng bài viết và trang, giống WordPress: bài có trạng thái 'future' tới giờ thì chuyển sang 'publish'.
 * Không bắt buộc máy chủ có cron: lượt truy cập đầu tiên sau giờ hẹn sẽ đăng bài trước khi trang được hiển thị.
 */
class Scheduler
{
    const MODELS = ['post' => PostModel::class, 'page' => PageModel::class];

    /** Giờ hẹn gần nhất (timestamp), 0 là không có bài nào đang hẹn */
    const NEXT = 'bm_next_scheduled';

    /**
     * Chốt trạng thái và ngày đăng sẽ lưu.
     *
     * @param array $data Cần có 'status' đã qua PostPolicy::status(), có thể có 'created_at'
     * @param object|null $item Bài đang có, null nếu tạo mới
     */
    public static function resolve(array $data, $item = null): array
    {
        if (!DatabaseUpgrade::canSchedule() || !in_array($data['status'], ['publish', 'future'], true)) {
            return $data;
        }

        $current = $item?->created_at;
        $date = !empty($data['created_at']) ? Carbon::parse($data['created_at']) : $current;

        if ($date && $date->isFuture()) {
            // Ô ngày trong form chỉ có tới phút
            $sameDate = $current && $date->format('Y-m-d H:i') === $current->format('Y-m-d H:i');

            if ($data['status'] === 'publish' && $sameDate && $item->status === 'publish') {
                return $data; // Bài đã đăng từ trước với ngày ở tương lai thì giữ nguyên
            }
            if ($data['status'] === 'publish' && $sameDate && $item->status === 'future') {
                $data['created_at'] = now()->toDateTimeString(); // Đang hẹn giờ mà chọn Xuất bản là đăng ngay
                return $data;
            }

            $data['status'] = 'future';
            return $data;
        }

        if ($data['status'] === 'future') {
            // Giờ hẹn vừa qua trong lúc đang sửa bài thì đăng luôn
            if (!$item || !in_array($item->status, ['future', 'publish'], true)) {
                throw ValidationException::withMessages(['created_at' => __('admin::global.Ngày hẹn đăng phải sau thời điểm hiện tại')]);
            }
            $data['status'] = 'publish';
        }

        return $data;
    }

    /** Câu báo sau khi lưu */
    public static function message($item, string $default): string
    {
        return $item->status === 'future'
            ? __('admin::global.Đã hẹn giờ đăng lúc') . ' ' . $item->created_at->format('d/m/Y H:i')
            : $default;
    }

    /** Ghi lại giờ hẹn gần nhất, để các lượt truy cập khác không phải truy vấn */
    public static function sync(): void
    {
        if (!DatabaseUpgrade::canSchedule()) return;

        $dates = [];
        foreach (self::MODELS as $model) {
            $dates[] = $model::where('status', 'future')->min('created_at');
        }
        $dates = array_filter($dates);

        update_option(self::NEXT, $dates ? Carbon::parse(min($dates))->getTimestamp() : 0);
    }

    public static function due(): bool
    {
        if (!DatabaseUpgrade::canSchedule()) return false;

        $next = get_option(self::NEXT);

        return $next === null || ((int) $next > 0 && (int) $next <= time());
    }

    /** Đăng các bài đã tới giờ. Trả về số bài đã đăng */
    public static function publishDue(): int
    {
        if (!static::due()) return 0;

        $total = 0;
        foreach (self::MODELS as $type => $model) {
            foreach ($model::where('status', 'future')->where('created_at', '<=', now())->pluck('id') as $id) {
                // Nhiều lượt truy cập cùng lúc thì chỉ một lượt đổi được trạng thái
                if (!$model::where('id', $id)->where('status', 'future')->update(['status' => 'publish'])) continue;

                $total++;
                try {
                    // Không gọi save_post: plugin nghe hook đó để đọc form soạn bài, mà ở đây không có form
                    do_action('publish_scheduled', $type, $model::find($id));
                } catch (\Throwable $e) {
                    report($e); // Plugin lỗi không được làm hỏng lượt truy cập
                }
            }
        }

        static::sync();

        // Trang chủ và trang danh mục đang lưu cache thì chưa có bài mới
        if ($total && function_exists('bm_clear_page_cache')) {
            bm_clear_page_cache();
        }

        return $total;
    }
}
