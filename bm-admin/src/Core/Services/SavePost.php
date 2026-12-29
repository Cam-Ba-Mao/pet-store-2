<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Gọi hook save_post khi không có form soạn bài: đổi trạng thái, sửa nhanh, khôi phục bản sửa.
 * Plugin SEO và mục lục đọc các ô của form trong hook này, thiếu ô thì ghi đè bằng giá trị trống,
 * nên ở đây điền sẵn giá trị đang lưu.
 */
class SavePost
{
    /** @param object|null $old Bài trước khi sửa, để biết tiêu đề SEO có đang tự lấy theo tiêu đề bài không */
    public static function fire(string $type, $item, $old = null): void
    {
        $request = request();
        $query = $request->query->all();
        $input = $request->request->all();

        $request->mergeIfMissing(apply_filters('bm_save_post_stored_fields', static::storedFields($type, $item, $old ?? $item), $type, $item));

        try {
            do_action('save_post', $item->id, $item, false);
        } finally {
            $request->query->replace($query);
            $request->request->replace($input);
        }
    }

    protected static function storedFields(string $type, $item, $old): array
    {
        $fields = [];

        $toc = $type === 'page'
            ? get_page_meta($item->id, 'bm_toc_enable_post', true)
            : get_post_meta($item->id, 'bm_toc_enable_post', true);
        if ($toc) $fields['bm_toc_enable_post'] = 1;

        static $hasSeo = null;
        $hasSeo ??= Schema::hasTable('bm_seo_indexable');
        $seo = $hasSeo ? DB::table('bm_seo_indexable')->where(['object_id' => $item->id, 'object_type' => $type])->first() : null;

        if ($seo) {
            // Bằng tiêu đề, mô tả tự sinh từ bài cũ thì để plugin sinh lại theo bài mới
            $auto = [$old->excerpt, Str::limit(strip_tags((string) $old->content), 160)];
            if ($seo->seo_title && $seo->seo_title !== $old->title) $fields['seo_title'] = $seo->seo_title;
            if ($seo->meta_desc && !in_array($seo->meta_desc, $auto, true)) $fields['meta_desc'] = $seo->meta_desc;
            if ($seo->is_robots_noindex) $fields['noindex'] = 1;
        }
        // Plugin SEO lấy ô tóm tắt trước, rồi mới tới nội dung
        if ($item->excerpt) $fields['excerpt'] = $item->excerpt;

        return $fields;
    }
}
