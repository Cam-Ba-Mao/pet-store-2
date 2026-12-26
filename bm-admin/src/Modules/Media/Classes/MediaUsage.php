<?php
namespace BmAdmin\Modules\Media\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;

/**
 * Tìm những nơi đang dùng một file (hoặc cả thư mục) trong uploads/.
 */
class MediaUsage
{
    /**
     * Những nơi cần tìm. Plugin bổ sung qua filter `media_usage_sources`.
     * - table, title:  bảng chứa nội dung và cột (hoặc hàm) lấy tên
     * - key:           cột khóa chính, mặc định là id
     * - columns:       cột có thể chứa đường dẫn file => tên hiển thị
     * - children:      bảng phụ, mỗi mục gồm [bảng, cột trỏ về id, [cột => tên hiển thị], điều kiện]
     * - url:           đường dẫn trang sửa trong bm-admin
     */
    public static function sources(): array
    {
        return apply_filters('media_usage_sources', [
            'post' => [
                'label' => 'Bài viết', 'table' => 'bm_posts', 'title' => 'title', 'url' => 'post/edit/{id}',
                'columns' => ['thumbnail' => 'Ảnh đại diện', 'excerpt' => 'Mô tả ngắn', 'content' => 'Nội dung'],
                'children' => [['bm_post_meta', 'post_id', ['meta_value' => 'Thông tin thêm']]],
            ],
            'page' => [
                'label' => 'Trang', 'table' => 'bm_pages', 'title' => 'title', 'url' => 'page/edit/{id}',
                'columns' => ['thumbnail' => 'Ảnh đại diện', 'excerpt' => 'Mô tả ngắn', 'content' => 'Nội dung'],
                'children' => [['bm_page_meta', 'page_id', ['meta_value' => 'Thông tin thêm']]],
            ],
            'post_category' => [
                'label' => 'Danh mục', 'table' => 'bm_post_categories', 'title' => 'title', 'url' => 'post/category/edit/{id}',
                'columns' => ['thumbnail' => 'Ảnh đại diện', 'description' => 'Mô tả'],
            ],
            'post_tag' => [
                'label' => 'Thẻ', 'table' => 'bm_post_tags', 'title' => 'title', 'url' => 'post/tag/edit/{id}',
                'columns' => ['description' => 'Mô tả'],
            ],
            'user' => [
                'label' => 'Thành viên', 'table' => 'bm_users', 'title' => 'display_name', 'url' => 'user/edit/{id}',
                'columns' => ['avatar' => 'Ảnh đại diện'],
            ],
            'option' => [
                'label' => 'Cài đặt', 'table' => 'bm_options', 'key' => 'option_id', 'url' => 'options',
                'title' => fn ($row) => [
                    'logo' => 'Logo', 'favicon' => 'Favicon', 'pic_nophoto' => 'Ảnh mặc định của bài viết',
                    'product_pic_nophoto' => 'Ảnh mặc định của sản phẩm', 'avatar_qtv' => 'Ảnh quản trị viên',
                ][$row->option_name] ?? $row->option_name,
                'columns' => ['option_value' => ''],
            ],
        ]);
    }

    /**
     * @param  string[] $paths đường dẫn tính từ uploads/, không có / ở đầu. Kết thúc bằng / là thư mục
     * @return array [đường dẫn => [['label', 'title', 'fields', 'url'], ...]]
     */
    public static function find(array $paths): array
    {
        $result = array_fill_keys($paths, []);
        if (!$paths) {
            return $result;
        }

        $needles = self::needles($paths);
        $patterns = [];
        foreach ($paths as $path) {
            $patterns[$path] = self::pattern($path);
        }

        foreach (self::sources() as $source) {
            // [đường dẫn => [id => [tên cột hiển thị => true]]]
            $hits = [];
            $key = $source['key'] ?? 'id';
            $tables = array_merge($source['columns'] ? [[$source['table'], $key, $source['columns']]] : [], $source['children'] ?? []);
            foreach ($tables as $table) {
                self::scan($hits, $needles, $patterns, ...$table);
            }
            if (!$hits) {
                continue;
            }

            $ids = array_keys(array_replace(...array_values($hits)));
            $rows = DB::table($source['table'])->whereIn($key, $ids)->get()->keyBy($key);

            foreach ($hits as $path => $objects) {
                foreach ($objects as $id => $fields) {
                    if (!$row = $rows[$id] ?? null) {
                        continue; // Dữ liệu của nội dung đã bị xóa
                    }
                    $title = is_string($source['title']) ? $row->{$source['title']} : $source['title']($row);
                    $result[$path][] = [
                        'label'  => $source['label'],
                        'title'  => $title ?: '#' . $id,
                        'fields' => implode(', ', array_filter(array_keys($fields))),
                        'url'    => url('bm-admin/' . (is_string($source['url']) ? str_replace('{id}', $id, $source['url']) : $source['url']($row))),
                    ];
                }
            }
        }

        return $result;
    }

    private static function scan(array &$hits, array $needles, array $patterns, string $table, string $key, array $columns, array $where = []): void
    {
        $rows = DB::table($table)->select(array_merge([$key], array_keys($columns)))->where($where)
            ->where(function ($query) use ($columns, $needles) {
                foreach (array_keys($columns) as $column) {
                    foreach ($needles as $needle) {
                        $query->orWhere($column, 'like', $needle);
                    }
                }
            })->cursor();

        foreach ($rows as $row) {
            foreach ($columns as $column => $label) {
                $text = self::normalize((string) $row->$column);
                foreach ($patterns as $path => $pattern) {
                    // Khác 0: khớp, hoặc chuỗi hỏng không kiểm tra được thì coi như đang dùng cho chắc
                    if ($text !== '' && preg_match($pattern, $text) !== 0) {
                        $hits[$path][$row->$key][$label] = true;
                    }
                }
            }
        }
    }

    /** Điều kiện LIKE để lọc sơ bộ theo tên file, gồm cả cách viết đã mã hóa trong HTML, URL và JSON */
    private static function needles(array $paths): array
    {
        $needles = [];
        foreach ($paths as $path) {
            $name = basename($path);
            foreach ([$name, rawurlencode($name), e($name), trim(json_encode($name), '"')] as $text) {
                foreach (str_ends_with($path, '/') ? ['/', '\/'] : [''] as $end) {
                    $needles[] = '%' . addcslashes($text . $end, '%_\\') . '%';
                }
            }
        }

        return array_values(array_unique($needles));
    }

    /** Khớp đúng đường dẫn: tìm "logo.png" thì không nhận "old-logo.png" hay "post/logo.png" */
    private static function pattern(string $path): string
    {
        $end = str_ends_with($path, '/') ? '' : '(?=$|["\'()?#&,;<|\\\\\s])';

        return '~(?:uploads/|(?:^|["\'(=,;>\s])/?)' . preg_quote($path, '~') . $end . '~iu';
    }

    private static function normalize(string $text): string
    {
        $text = str_replace('\/', '/', $text);
        $text = preg_replace_callback('/(?:\\\\u[0-9a-f]{4})+/i', fn ($match) => json_decode('"' . $match[0] . '"') ?? $match[0], $text) ?? $text;
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5);

        // Ghép thêm bản đã giải mã URL (tên file có dấu cách, có dấu tiếng Việt)
        return str_contains($text, '%') ? $text . ' ' . rawurldecode($text) : $text;
    }
}
