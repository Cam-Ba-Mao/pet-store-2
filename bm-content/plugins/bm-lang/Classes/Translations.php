<?php
namespace BmContent\Plugins\BmLang\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;

/**
 * Nơi duy nhất đọc/ghi quan hệ bản dịch trong bảng bm_translations.
 * Kết quả đọc được nhớ trong 1 request và tự xóa mỗi khi ghi.
 */
class Translations
{
    /** Bảng dữ liệu của từng loại nội dung */
    const TABLES = [
        'page'               => 'bm_pages',
        'post'               => 'bm_posts',
        'post_category'      => 'bm_post_categories',
        'post_tag'           => 'bm_post_tags',
        'product'            => 'bm_products',
        'product_category'   => 'bm_product_categories',
        'product_attributes' => 'bm_product_attributes',
    ];

    private static array $siblings = [];
    private static array $maps = [];

    public static function query(string $type)
    {
        return DB::table('bm_translations')->where('object_type', $type);
    }

    /** Các bản dịch cùng nhóm với 1 object: [mã ngôn ngữ => object_id] */
    public static function siblings(string $type, $objectId): array
    {
        return self::$siblings["$type:$objectId"] ??= self::query($type)
            ->whereIn('translation_group', self::query($type)->where('object_id', $objectId)->select('translation_group'))
            ->orderByDesc('id')
            ->pluck('object_id', 'lang')
            ->all();
    }

    /**
     * Toàn bộ bản dịch của 1 loại, dùng cho danh sách và form trong admin (1 truy vấn thay vì 1 truy vấn/dòng)
     *
     * @return array{objects: array, groups: array} objects[id] = {lang, translation_group}, groups[nhóm][lang] = id
     */
    public static function map(string $type): array
    {
        if (isset(self::$maps[$type])) {
            return self::$maps[$type];
        }

        $map  = ['objects' => [], 'groups' => []];
        $rows = self::query($type)->orderByDesc('is_default')->orderBy('id')
            ->get(['object_id', 'lang', 'translation_group']);

        foreach ($rows as $row) {
            $map['objects'][$row->object_id] ??= $row;
            $map['groups'][$row->translation_group][$row->lang] ??= $row->object_id;
        }

        return self::$maps[$type] = $map;
    }

    /** Mã nhóm mới, không trùng nhóm nào đang có */
    public static function nextGroup(): int
    {
        return (int) DB::table('bm_translations')->max('translation_group') + 1;
    }

    /**
     * Lưu ngôn ngữ của 1 object và đưa các bản dịch được chọn vào cùng nhóm
     *
     * @param array $linked [mã ngôn ngữ => object_id]
     */
    public static function save(string $type, int $objectId, ?string $lang, $groupId = null, array $linked = []): void
    {
        DB::transaction(function () use ($type, $objectId, $lang, $groupId, $linked) {
            $current = get_translation($objectId, $type);
            $lang    = $lang ?: ($current->lang ?? pll_default_language());
            $group   = (int) ($groupId ?: ($current->translation_group ?? self::nextGroup()));

            self::put($type, $objectId, $lang, $group, $current);

            foreach (array_filter($linked) as $linkedLang => $linkedId) {
                // Bài khác đang giữ ngôn ngữ này trong nhóm thì tách ra nhóm riêng
                $replaced = self::query($type)
                    ->where('translation_group', $group)
                    ->where('lang', $linkedLang)
                    ->whereNotIn('object_id', [$linkedId, $objectId])
                    ->pluck('id');

                foreach ($replaced as $id) {
                    DB::table('bm_translations')->where('id', $id)
                        ->update(['translation_group' => self::nextGroup(), 'updated_at' => now()]);
                }

                self::put($type, (int) $linkedId, $linkedLang, $group, get_translation($linkedId, $type), false);
            }

            self::ensureDefault($type, $group);
        });

        self::flush();
    }

    /** Xóa bản dịch của object, nếu là bản gốc thì chọn bản khác trong nhóm lên thay */
    public static function delete(string $type, int $objectId): void
    {
        $groups = self::query($type)->where('object_id', $objectId)->where('is_default', 1)->pluck('translation_group');
        self::query($type)->where('object_id', $objectId)->delete();

        foreach ($groups as $group) {
            self::ensureDefault($type, $group);
        }

        self::flush();
    }

    /** Mỗi nhóm có đúng 1 bản gốc (is_default = 1) */
    private static function ensureDefault(string $type, int $group): void
    {
        $rows    = self::query($type)->where('translation_group', $group)->orderBy('id')->get(['id', 'is_default']);
        $default = $rows->firstWhere('is_default', 1) ?? $rows->first();

        if ($default && $rows->where('is_default', 1)->count() !== 1) {
            self::query($type)->where('translation_group', $group)
                ->update(['is_default' => DB::raw('id = ' . (int) $default->id)]);
        }
    }

    private static function put(string $type, int $objectId, string $lang, int $group, ?object $row, bool $changeLang = true): void
    {
        $data = [
            'translation_group' => $group,
            'is_default'        => (int) ($lang === pll_default_language()),
            'updated_at'        => now(),
        ];

        if ($row) {
            DB::table('bm_translations')->where('id', $row->id)->update($data + ($changeLang ? ['lang' => $lang] : []));
        } else {
            DB::table('bm_translations')->insert($data + [
                'object_id'   => $objectId,
                'object_type' => $type,
                'lang'        => $lang,
                'created_at'  => now(),
            ]);
        }
    }

    private static function flush(): void
    {
        self::$siblings = self::$maps = [];
    }
}
