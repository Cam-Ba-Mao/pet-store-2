<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Page\Models\PageModel;
use BmAdmin\Modules\Post\Models\PostModel;
use Illuminate\Support\Facades\DB;

/** Lịch sử bản sửa và bản tự động lưu của bài viết, trang */
class Revisions
{
    const FIELDS = ['title', 'content', 'excerpt'];
    const MODELS = ['post' => PostModel::class, 'page' => PageModel::class];

    public static function init(): void
    {
        add_action('bm_ajax_autosave', [self::class, 'ajaxAutosave']);
    }

    protected static function table(string $type, $id, string $kind = 'revision')
    {
        return DB::table('bm_revisions')->where(['object_type' => $type, 'object_id' => $id, 'kind' => $kind]);
    }

    protected static function add(string $type, $id, array $fields, $userId, $time, string $kind = 'revision'): void
    {
        DB::table('bm_revisions')->insert($fields + [
            'object_type' => $type, 'object_id' => $id, 'user_id' => $userId, 'kind' => $kind, 'created_at' => $time,
        ]);
    }

    protected static function fields($item): array
    {
        return ['title' => $item->title, 'content' => $item->content, 'excerpt' => $item->excerpt];
    }

    public static function same($a, $b): bool
    {
        foreach (self::FIELDS as $field) {
            // Trình duyệt gửi xuống dòng dạng \r\n, nên không tính là khác nhau
            if (str_replace("\r\n", "\n", (string) $a->$field) !== str_replace("\r\n", "\n", (string) $b->$field)) return false;
        }

        return true;
    }

    /** Lưu nội dung mới và ghi vào lịch sử. Gọi thay cho $item->update() */
    public static function update(string $type, $item, array $data): void
    {
        $old = clone $item;
        $item->update($data);

        if (!DatabaseUpgrade::ready()) return;

        // Đã lưu thật thì bản tự động lưu của người này không cần nữa
        static::table($type, $item->id, 'autosave')->where('user_id', session('user_id'))->delete();

        if (static::same($old, $item)) return;

        // Bài có từ trước chưa có lịch sử nào, nên giữ lại cả bản gốc
        if (!static::table($type, $item->id)->exists()) {
            static::add($type, $item->id, static::fields($old), $old->user_id, $old->updated_at ?? $old->created_at ?? now());
        }
        static::add($type, $item->id, static::fields($item), session('user_id'), now());

        $keep = max(1, (int) apply_filters('bm_revisions_to_keep', 20, $type, $item));
        $oldest = static::table($type, $item->id)->orderByDesc('id')->skip($keep)->value('id');
        if ($oldest) {
            static::table($type, $item->id)->where('id', '<=', $oldest)->delete();
        }
    }

    public static function find(string $type, $id)
    {
        return DatabaseUpgrade::ready() ? DB::table('bm_revisions')->where('object_type', $type)->find($id) : null;
    }

    public static function list(string $type, $id)
    {
        if (!DatabaseUpgrade::ready()) return collect();

        return static::table($type, $id)->leftJoin('bm_users', 'bm_users.id', '=', 'bm_revisions.user_id')
            ->orderByDesc('bm_revisions.id')
            ->get(['bm_revisions.id', 'bm_revisions.created_at', 'bm_users.display_name']);
    }

    /** Bản tự động lưu của người đang đăng nhập, nếu mới hơn và khác bài đã lưu */
    public static function pendingAutosave(string $type, $item)
    {
        if (!DatabaseUpgrade::ready()) return null;

        $autosave = static::table($type, $item->id, 'autosave')->where('user_id', session('user_id'))->first();
        if (!$autosave || static::same($autosave, $item)) return null;

        return !$item->updated_at || $item->updated_at->lte($autosave->created_at) ? $autosave : null;
    }

    public static function forget(string $type, $ids): void
    {
        if (DatabaseUpgrade::ready()) {
            DB::table('bm_revisions')->where('object_type', $type)->whereIn('object_id', (array) $ids)->delete();
        }
    }

    public static function ajaxAutosave($request)
    {
        $type = $request->input('type');
        if (!is_string($type) || !isset(self::MODELS[$type]) || !DatabaseUpgrade::ready()) {
            return response()->json(['success' => false], 400);
        }
        if ($denied = bm_ajax_guard([[$type, 'edit']])) return $denied;

        $item = self::MODELS[$type]::find($request->integer('id'));
        if (!$item || !PostPolicy::canEdit($type, $item)) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền sửa nội dung này.'], 403);
        }

        HtmlFilter::request($request, $type);
        $data = $request->validate([
            'title' => 'nullable|string|max:255', 'content' => 'nullable|string', 'excerpt' => 'nullable|string',
        ]);
        $fields = array_merge(array_fill_keys(self::FIELDS, null), $data);

        static::table($type, $item->id, 'autosave')->where('user_id', session('user_id'))->delete();
        if (!static::same((object) $fields, $item)) {
            static::add($type, $item->id, $fields, session('user_id'), now(), 'autosave');
        }

        return response()->json(['success' => true, 'time' => now()->format('H:i')]);
    }

    /**
     * So sánh từng dòng, trả về [[loại, nội dung], ...] với loại là '=', '-' hoặc '+'
     */
    public static function diff(?string $old, ?string $new): array
    {
        $split = function ($html) {
            $html = preg_replace('#(</(?:p|li|h[1-6]|div|tr|ul|ol|table|blockquote|figure)>|<br\s*/?>)#i', "$1\n", (string) $html);
            return array_values(array_filter(array_map('trim', preg_split('/\R/', $html)), 'strlen'));
        };
        $a = $split($old);
        $b = $split($new);

        // Bỏ phần giống nhau ở đầu và cuối, để bài dài vẫn so sánh nhanh
        $head = $tail = [];
        while ($a && $b && $a[0] === $b[0]) { $head[] = ['=', array_shift($a)]; array_shift($b); }
        while ($a && $b && end($a) === end($b)) { array_unshift($tail, ['=', array_pop($a)]); array_pop($b); }

        $n = count($a);
        $m = count($b);
        $out = [];

        if ($n * $m > 400000) {
            foreach ($a as $line) $out[] = ['-', $line];
            foreach ($b as $line) $out[] = ['+', $line];
            return array_merge($head, $out, $tail);
        }

        $len = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $len[$i][$j] = $a[$i] === $b[$j] ? $len[$i + 1][$j + 1] + 1 : max($len[$i + 1][$j], $len[$i][$j + 1]);
            }
        }
        for ($i = $j = 0; $i < $n || $j < $m;) {
            if ($i < $n && $j < $m && $a[$i] === $b[$j]) { $out[] = ['=', $a[$i]]; $i++; $j++; }
            elseif ($i < $n && ($j >= $m || $len[$i + 1][$j] >= $len[$i][$j + 1])) $out[] = ['-', $a[$i++]];
            else $out[] = ['+', $b[$j++]];
        }

        return array_merge($head, $out, $tail);
    }
}
