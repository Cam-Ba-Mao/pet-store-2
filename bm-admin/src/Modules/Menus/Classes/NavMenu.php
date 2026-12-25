<?php
namespace BmAdmin\Modules\Menus\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Menus\Models\MenuModel;
use BmAdmin\Modules\Page\Models\PageModel;
use BmAdmin\Modules\Post\Models\PostModel;
use BmAdmin\Modules\Post\Models\PostCategoryModel;
use BmAdmin\Modules\Post\Models\TagModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menu có tên + gán vị trí hiển thị (tương đương nav-menu.php của WordPress).
 *
 * - Các mục menu nằm trong bảng bm_menus, cột `location` là mã (key) của menu chứa nó.
 * - Option `nav_menus`:          { lang: { key: { name, auto_add } } }
 * - Option `nav_menu_locations`: { lang: { vị trí: key | '' } }
 *
 * Dữ liệu cũ (cột `location` chính là tên vị trí) vẫn chạy bình thường: vị trí chưa được
 * gán sẽ dùng menu có key trùng tên vị trí.
 */
class NavMenu
{
    const MAX_DEPTH = 11;

    protected static array $objects = [];

    /** Bổ sung các cột còn thiếu cho database cài từ phiên bản cũ */
    public static function ensureColumns(): void
    {
        $columns = ['target' => 50, 'attr_title' => 255, 'rel' => 255, 'description' => 1000];
        $missing = array_diff_key($columns, array_flip(Schema::getColumnListing('bm_menus')));

        if ($missing) {
            Schema::table('bm_menus', function (Blueprint $table) use ($missing) {
                foreach ($missing as $column => $length) {
                    $table->string($column, $length)->nullable();
                }
            });
        }
    }

    /* ---------------------------------------------------------------- Menu */

    /** Tất cả menu của một ngôn ngữ: [key => ['name' => , 'auto_add' => ]] */
    public static function all(string $lang): array
    {
        $menus = self::option('nav_menus')[$lang] ?? [];

        // Menu tạo từ trước khi có chức năng đặt tên
        $legacyKeys = MenuModel::where('lang', $lang)->whereNotNull('location')->distinct()->pluck('location');
        $locations  = self::locations();
        foreach ($legacyKeys as $key) {
            $menus[$key] ??= ['name' => $locations[$key] ?? $key, 'auto_add' => false];
        }

        uasort($menus, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));

        return $menus;
    }

    public static function create(string $name, string $lang): string
    {
        $number = 1;
        foreach (self::option('nav_menus') as $menus) {
            foreach (array_keys($menus) as $key) {
                if (preg_match('/^nav-(\d+)$/', $key, $m)) {
                    $number = max($number, (int) $m[1] + 1);
                }
            }
        }

        $key = 'nav-' . $number;
        self::put($key, $lang, $name, false);

        return $key;
    }

    public static function put(string $key, string $lang, string $name, bool $autoAdd): void
    {
        $all = self::option('nav_menus');
        $all[$lang][$key] = ['name' => $name, 'auto_add' => $autoAdd];
        update_option('nav_menus', $all);
    }

    public static function delete(string $key, string $lang): void
    {
        $assigned = array_keys(self::assignments($lang), $key, true);

        MenuModel::where('location', $key)->where('lang', $lang)->delete();

        $all = self::option('nav_menus');
        unset($all[$lang][$key]);
        update_option('nav_menus', $all);

        self::assign($lang, array_fill_keys($assigned, ''));
    }

    /* -------------------------------------------------------------- Vị trí */

    /** Các vị trí theme hỗ trợ: [vị trí => tên] */
    public static function locations(): array
    {
        return (array) apply_filters('menu_locations', []);
    }

    /** Key của menu đang gán cho một vị trí (dùng cho cả frontend) */
    public static function forLocation(string $location, string $lang): string
    {
        return self::option('nav_menu_locations')[$lang][$location] ?? $location;
    }

    /** [vị trí => key menu | ''], chỉ trả về menu thực sự tồn tại */
    public static function assignments(string $lang, ?array $menus = null): array
    {
        $menus ??= self::all($lang);
        $result = [];
        foreach (array_keys(self::locations()) as $location) {
            $key = self::forLocation($location, $lang);
            $result[$location] = isset($menus[$key]) ? $key : '';
        }
        return $result;
    }

    public static function assign(string $lang, array $map): void
    {
        $all = self::option('nav_menu_locations');
        $all[$lang] = array_merge($all[$lang] ?? [], $map);
        update_option('nav_menu_locations', $all);
    }

    /* ------------------------------------------------------- Loại nội dung */

    /**
     * Các loại nội dung thêm được vào menu. Plugin bổ sung qua filter `menu_item_types`.
     * - status:    chỉ lấy bản ghi đã xuất bản
     * - translate: object_type trong bảng dịch của plugin ngôn ngữ
     */
    public static function types(): array
    {
        return apply_filters('menu_item_types', [
            'page' => [
                'label' => 'Trang', 'plural' => 'Trang', 'model' => PageModel::class,
                'status' => true, 'hierarchical' => true, 'translate' => 'page',
                'link' => fn ($item, $lang) => get_permalink($item, 'page'),
            ],
            'post' => [
                'label' => 'Bài viết', 'plural' => 'Bài viết', 'model' => PostModel::class,
                'status' => true, 'hierarchical' => false, 'translate' => 'post',
                'link' => fn ($item, $lang) => get_permalink($item, 'post'),
            ],
            'category' => [
                'label' => 'Danh mục', 'plural' => 'Danh mục', 'model' => PostCategoryModel::class,
                'status' => false, 'hierarchical' => true, 'translate' => 'post_category',
                'link' => fn ($item, $lang) => get_category_link($item, $lang),
            ],
            'tag' => [
                'label' => 'Thẻ', 'plural' => 'Thẻ', 'model' => TagModel::class,
                'status' => false, 'hierarchical' => false, 'translate' => 'post_tag',
                'link' => fn ($item, $lang) => get_tag_link($item, $lang),
            ],
        ]);
    }

    /** Bản ghi gốc của một mục menu (nhớ lại trong cùng request) */
    public static function object(?string $type, $id)
    {
        $config = self::types()[$type] ?? null;
        if (!$config || !$id) {
            return null;
        }

        $cacheKey = $type . ':' . $id;
        if (!array_key_exists($cacheKey, self::$objects)) {
            self::$objects[$cacheKey] = $config['model']::find($id);
        }

        return self::$objects[$cacheKey];
    }

    public static function objectUrl(?string $type, $id, string $lang): string
    {
        $object = self::object($type, $id);

        return $object ? (self::types()[$type]['link'])($object, $lang) : '#';
    }

    /** Danh sách nội dung cho cột trái: tab "Mới nhất", "Xem tất cả" hoặc "Tìm kiếm" */
    public static function browse(string $type, string $lang, string $tab = 'recent', string $keyword = '', int $page = 1): array
    {
        $config = self::types()[$type];
        $perPage = $tab === 'recent' ? 15 : 50;

        $columns = ['id', 'title'];
        if ($config['hierarchical']) {
            $columns[] = 'parent_id';
        }

        $query = $config['model']::select($columns);
        if ($config['status']) {
            $query->where('status', 'publish');
        }
        if ($tab === 'search') {
            $query->where('title', 'like', '%' . addcslashes($keyword, '%_\\') . '%');
        }
        $tab === 'recent' ? $query->orderByDesc('id') : $query->orderBy('title');

        $rows = apply_filters('menu_filter_objects_by_lang', $query->get(), $lang, $config['translate'])->values();

        $frontPage = $type === 'page' && get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;

        $items = [];
        if ($tab === 'all' && $config['hierarchical']) {
            self::flatten($rows->groupBy(fn ($row) => (int) $row->parent_id), $rows->pluck('id', 'id')->all(), $items);
        } else {
            foreach ($rows as $row) {
                $items[] = [$row, 0];
            }
        }

        // Trang chủ luôn nằm đầu tiên, giống WordPress
        if ($frontPage) {
            usort($items, fn ($a, $b) => ($b[0]->id === $frontPage) <=> ($a[0]->id === $frontPage));
        }

        $total = count($items);

        return [
            'pages' => $tab === 'recent' ? 1 : max(1, (int) ceil($total / $perPage)),
            'page'  => $page,
            'items' => array_map(fn ($entry) => [
                'id'    => $entry[0]->id,
                'title' => (string) $entry[0]->title,
                'depth' => $entry[1],
                'front' => $entry[0]->id === $frontPage,
                'url'   => self::objectUrl($type, $entry[0]->id, $lang),
            ], array_slice($items, ($page - 1) * $perPage, $perPage)),
        ];
    }

    /** Xếp cha - con thành danh sách phẳng; mục có cha không nằm trong danh sách được coi là gốc */
    protected static function flatten($groups, array $ids, array &$items): void
    {
        $walk = function ($parentId, $depth) use (&$walk, $groups, &$items) {
            foreach ($groups[$parentId] ?? [] as $row) {
                $items[] = [$row, $depth];
                $walk($row->id, $depth + 1);
            }
        };

        foreach ($groups as $parentId => $rows) {
            if (!isset($ids[$parentId])) {
                $walk($parentId, 0);
            }
        }
    }

    /* ---------------------------------------------------------- Mục menu */

    /** Các mục của menu theo thứ tự hiển thị, kèm độ sâu */
    public static function items(string $key, string $lang): array
    {
        $rows   = MenuModel::where('location', $key)->where('lang', $lang)->orderBy('menu_order')->orderBy('id')->get();
        $groups = $rows->groupBy(fn ($row) => (int) $row->parent_id);
        $types  = self::types();

        $flat = [];
        self::flatten($groups, $rows->pluck('id', 'id')->all(), $flat);

        return array_map(function ($entry) use ($types, $lang) {
            [$row, $depth] = $entry;
            $object = self::object($row->type, $row->object_id);

            return [
                'id'             => (string) $row->id,
                'type'           => $row->type,
                'type_label'     => $types[$row->type]['label'] ?? ($row->type === 'custom' ? 'Liên kết tự tạo' : $row->type),
                'object_id'      => $row->object_id,
                'title'          => (string) $row->title,
                'url'            => (string) $row->slug,
                'target'         => (string) $row->target,
                'class'          => (string) $row->class,
                'attr_title'     => (string) $row->attr_title,
                'rel'            => (string) $row->rel,
                'description'    => (string) $row->description,
                'icon'           => (string) $row->icon,
                'depth'          => min($depth, self::MAX_DEPTH),
                'invalid'        => $row->type !== 'custom' && !$object,
                'original_title' => $object ? (string) $object->title : '',
                'original_url'   => $object ? self::objectUrl($row->type, $row->object_id, $lang) : '',
            ];
        }, $flat);
    }

    /**
     * Lưu toàn bộ cấu trúc menu: thêm mục mới, cập nhật mục cũ, xóa mục không còn trong danh sách.
     * Quan hệ cha - con được tính lại từ độ sâu nên không thể tạo vòng lặp.
     */
    public static function saveItems(string $key, string $lang, array $items): void
    {
        $text  = fn ($value, $max = 255) => mb_substr(trim((string) $value), 0, $max) ?: null;

        DB::transaction(function () use ($key, $lang, $items, $text) {
            $existing  = MenuModel::where('location', $key)->where('lang', $lang)->get()->keyBy('id');
            $parents   = [];
            $prevDepth = -1;
            $kept      = [];

            foreach (array_values($items) as $order => $item) {
                $type = $item['type'] ?? 'custom';
                $row  = $existing[$item['id'] ?? 0] ?? null;

                // Mục cũ mất bản gốc (nội dung bị xóa, plugin bị tắt) được giữ nguyên, nhưng không cho thêm mới
                if (!$row && $type !== 'custom' && !self::object($type, $item['object_id'] ?? 0)) {
                    continue;
                }

                $depth     = max(0, min((int) ($item['depth'] ?? 0), $prevDepth + 1, self::MAX_DEPTH));
                $prevDepth = $depth;

                $objectId = $type === 'custom' ? null : ($row ? $row->object_id : (int) ($item['object_id'] ?? 0));
                $title    = trim((string) ($item['title'] ?? ''));
                if ($title === '') {
                    $title = self::object($type, $objectId)->title ?? '(không có tiêu đề)';
                }

                $row ??= new MenuModel(['type' => $type, 'object_id' => $objectId, 'active' => 1, 'location' => $key, 'lang' => $lang]);
                $row->fill([
                    'title'      => mb_substr($title, 0, 255),
                    'slug'       => $row->type === 'custom' ? self::cleanUrl((string) ($item['url'] ?? '')) : '#',
                    'icon'       => $text($item['icon'] ?? ''),
                    'class'      => $text($item['class'] ?? ''),
                    'target'     => ($item['target'] ?? '') === '_blank' ? '_blank' : null,
                    'attr_title' => $text($item['attr_title'] ?? ''),
                    'rel'        => $text($item['rel'] ?? ''),
                    'description' => $text($item['description'] ?? '', 1000),
                    'parent_id'  => $depth > 0 ? $parents[$depth - 1] : null,
                    'menu_order' => $order,
                ])->save();

                $parents[$depth] = $row->id;
                $kept[] = $row->id;
            }

            // Xóa sau khi đã cập nhật parent_id, vì khóa ngoại xóa dây chuyền cả mục con
            MenuModel::where('location', $key)->where('lang', $lang)->whereNotIn('id', $kept)->delete();
        });
    }

    /** Chặn các giao thức chạy được mã như javascript: */
    public static function cleanUrl(string $url): string
    {
        $url = trim($url);
        $probe = strtolower(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($url)));

        if ($url === '' || preg_match('/^(javascript|data|vbscript):/', $probe)) {
            return '#';
        }

        return mb_substr($url, 0, 255);
    }

    /** Tự động thêm trang gốc vừa xuất bản vào các menu có bật tùy chọn này */
    public static function autoAddPage($id, $page = null, $isNew = false): void
    {
        if (!$page instanceof PageModel || $page->status !== 'publish' || $page->parent_id) {
            return;
        }
        if (!$isNew && !$page->wasChanged('status')) {
            return;
        }

        foreach (self::option('nav_menus') as $lang => $menus) {
            $visible = apply_filters('menu_filter_objects_by_lang', collect([$page]), $lang, 'page');
            if ($visible->isEmpty()) {
                continue;
            }

            foreach ($menus as $key => $menu) {
                if (empty($menu['auto_add'])) {
                    continue;
                }
                $query = MenuModel::where('location', $key)->where('lang', $lang);
                if ((clone $query)->where('type', 'page')->where('object_id', $page->id)->exists()) {
                    continue;
                }
                MenuModel::create([
                    'title' => $page->title, 'slug' => '#', 'type' => 'page', 'object_id' => $page->id,
                    'menu_order' => (int) $query->max('menu_order') + 1, 'active' => 1,
                    'location' => $key, 'lang' => $lang,
                ]);
            }
        }
    }

    protected static function option(string $name): array
    {
        $value = get_option($name, []);
        return is_array($value) ? $value : [];
    }
}
