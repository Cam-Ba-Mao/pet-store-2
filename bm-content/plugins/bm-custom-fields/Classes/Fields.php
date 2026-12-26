<?php
namespace BmContent\Plugins\BmCustomFields\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;

/**
 * Mọi thứ về trường: hiển thị ô nhập, dọn dữ liệu gửi lên, dọn cấu hình.
 * Trang thường, trang Option và hàng trong bộ lặp đều dùng chung ở đây.
 */
class Fields
{
    const TYPES = [
        'text'     => 'Văn bản ngắn (Text)',
        'textarea' => 'Văn bản dài (Textarea)',
        'editor'   => 'Trình soạn thảo (WYSIWYG)',
        'number'   => 'Số (Number)',
        'toggle'   => 'Bật / Tắt (True / False)',
        'select'   => 'Select',
        'image'    => 'Hình ảnh (Image)',
        'gallery'  => 'Thư viện ảnh (Gallery)',
        'file'     => 'Tệp tin (File)',
        'link'     => 'Liên kết (Link)',
        'repeater' => 'Bộ lặp (Repeater)',
        'tab'      => 'Thẻ (Tab)',
    ];

    const ICONS = [
        'text'     => 'fa-font',
        'textarea' => 'fa-align-left',
        'editor'   => 'fa-pen-to-square',
        'number'   => 'fa-hashtag',
        'toggle'   => 'fa-toggle-on',
        'select'   => 'fa-square-caret-down',
        'image'    => 'fa-image',
        'gallery'  => 'fa-images',
        'file'     => 'fa-file',
        'link'     => 'fa-link',
        'repeater' => 'fa-infinity',
        'tab'      => 'fa-folder',
    ];

    // Loại dùng được làm trường con của bộ lặp
    const SUB_TYPES = ['text', 'textarea', 'editor', 'number', 'toggle', 'image', 'gallery', 'file', 'link'];

    // Phép so sánh của điều kiện hiển thị, cách tính nằm ở conditions.js
    const OPERATORS = ['not_empty', 'empty', '==', '!=', '>', '<', 'contains'];

    const SOURCES = [
        'custom'           => '-- Giá trị tĩnh cố định --',
        'page'             => 'Trang (Page)',
        'post'             => 'Bài viết (Post)',
        'post_category'    => 'Danh mục Bài viết (Post Category)',
        'post_tag'         => 'Thẻ Bài viết (Post Tag)',
        'product'          => 'Sản phẩm (Product)',
        'product_category' => 'Danh mục Sản phẩm (Product Category)',
    ];

    // Thiết lập thêm nào dùng được cho loại trường nào
    const SETTINGS = [
        'required'     => ['text', 'textarea', 'editor', 'number', 'select', 'image', 'gallery', 'file', 'link', 'repeater'],
        'instructions' => ['text', 'textarea', 'editor', 'number', 'toggle', 'select', 'image', 'gallery', 'file', 'link', 'repeater'],
        'default'      => ['text', 'textarea', 'number', 'toggle', 'select'],
        'min'          => ['number'],
        'max'          => ['number'],
    ];

    /** Trang có trường Link thì mới in hộp thoại chọn liên kết */
    public static bool $hasLink = false;

    /**
     * Giải mã cột JSON trong bảng, luôn trả về mảng
     */
    public static function decode($json): array
    {
        $data = json_decode((string) $json, true);

        return is_array($data) ? $data : [];
    }

    /**
     * Hiển thị cả nhóm trường, chia theo tab nếu có
     *
     * @param string $name Tiền tố name, ví dụ fields[home]
     * @param string $id   Tiền tố id, ví dụ fields_home
     */
    public static function renderGroup(array $fields, array $values, string $name, string $id): string
    {
        $before = [];
        $tabs = [];
        foreach ($fields as $field) {
            if (($field['type'] ?? '') === 'tab') {
                $tabs[] = ['tab' => $field, 'fields' => []];
            } elseif ($tabs) {
                $tabs[count($tabs) - 1]['fields'][] = $field;
            } else {
                $before[] = $field;
            }
        }

        $id = preg_replace('/\W+/', '_', $id);

        return view('bm-custom-fields::admin.fields._group', compact('before', 'tabs', 'values', 'name', 'id'))->render();
    }

    /**
     * Giá trị để hiện trong ô nhập. Trường chưa từng lưu thì lấy giá trị mặc định.
     */
    public static function valueOf(array $field, array $values)
    {
        return array_key_exists($field['key'], $values) ? $values[$field['key']] : ($field['default'] ?? null);
    }

    /**
     * Hiển thị một ô nhập
     */
    public static function render(array $field, $value, string $inputName, string $inputId): string
    {
        $type = $field['type'] ?? 'text';
        $view = 'bm-custom-fields::admin.fields.' . $type;
        if ($type === 'tab' || !isset(self::TYPES[$type])) {
            return '';
        }

        $data = [
            'field'     => $field,
            'value'     => self::cast($field, $value),
            'inputName' => $inputName,
            'inputId'   => $inputId,
        ];

        // Bộ lặp có khung riêng, các loại khác dùng chung khung nhãn + ô nhập + hướng dẫn
        return $type === 'repeater'
            ? view($view, $data)->render()
            : view('bm-custom-fields::admin.fields._wrap', $data + ['input' => $view])->render();
    }

    /**
     * Đưa giá trị về đúng kiểu của trường. Trường đổi loại thì dữ liệu cũ có thể khác kiểu.
     */
    private static function cast(array $field, $value)
    {
        switch ($field['type'] ?? 'text') {
            case 'toggle':
                return is_scalar($value) && $value !== '0' && (bool) $value;

            case 'number':
                return is_numeric($value) ? $value + 0 : null;

            case 'gallery':
                return array_values(array_filter((array) $value, fn ($item) => is_string($item) && $item !== ''));

            case 'link':
                $value = is_array($value) ? $value : ['url' => $value];
                return array_map(
                    fn ($part) => is_scalar($value[$part] ?? null) ? $value[$part] : null,
                    ['title' => 'title', 'url' => 'url', 'target' => 'target']
                );

            case 'select':
                $value = array_values(array_filter((array) $value, fn ($item) => is_scalar($item) && $item !== ''));
                return self::isMultiple($field) ? $value : ($value[0] ?? null);

            case 'repeater':
                return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];

            default:
                return is_scalar($value) ? $value : null;
        }
    }

    /**
     * Select chọn được nhiều mục, trừ khi thiết lập là chỉ một mục
     */
    public static function isMultiple(array $field): bool
    {
        return ($field['multiple'] ?? 1) == 1;
    }

    /**
     * Lấy dữ liệu gửi lên theo cấu hình. Giá trị của trường không thuộc nhóm này ($saved) được giữ nguyên.
     */
    public static function collect(array $fields, $input, array $saved = []): array
    {
        $input = is_array($input) ? $input : [];

        foreach ($fields as $field) {
            $key = $field['key'];
            $type = $field['type'] ?? 'text';
            if ($type === 'tab') {
                continue;
            }

            $value = self::cast($field, $input[$key] ?? null);

            if ($type === 'repeater') {
                $subs = $field['sub_fields'] ?? [];
                $rows = array_map(fn ($row) => self::collect($subs, $row), $value);
                $value = array_values(array_filter($rows, fn ($row) => self::isFilledRow($subs, $row)));
            } elseif ($type === 'link') {
                $value['url'] = normalize_url($value['url']);
                if (!self::hasData([$value['title'], $value['url']])) {
                    $value['target'] = null; // chỉ tick "Mở tab mới" thì coi như chưa nhập
                }
            } elseif ($type === 'text' && in_array($key, ['url', 'link'], true)) {
                $value = normalize_url($value);
            }

            $saved[$key] = $value;
        }

        return $saved;
    }

    /**
     * Hàng của bộ lặp có được nhập gì không. Ô Bật/Tắt và ô còn nguyên giá trị mặc định thì không tính.
     */
    private static function isFilledRow(array $subs, array $row): bool
    {
        foreach ($subs as $sub) {
            $value = $row[$sub['key']] ?? null;
            if ($sub['type'] !== 'toggle' && $value !== self::cast($sub, $sub['default'] ?? null) && self::hasData([$value])) {
                return true;
            }
        }

        return false;
    }

    public static function hasData(array $data): bool
    {
        foreach ($data as $value) {
            if (is_array($value) ? self::hasData($value) : !in_array($value, [null, '', false], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Dọn cấu hình trường từ form Tạo / Sửa nhóm, chỉ giữ phần thiết lập đúng loại trường
     */
    public static function config(array $input): array
    {
        return array_map(function ($field) {
            $type = $field['type'];
            $clean = ['label' => $field['label'], 'key' => $field['key'], 'type' => $type];

            if ($type === 'tab') {
                return $clean + ['placement' => $field['placement'] ?? 'top'];
            }

            if ($type === 'repeater') {
                $clean['sub_fields'] = self::config($field['sub_fields'] ?? []);
            } elseif ($type === 'editor' && isset($field['editor_mode'])) {
                $clean['editor_mode'] = $field['editor_mode'];
            } elseif ($type === 'select') {
                $clean['post_type'] = $field['post_type'] ?? 'custom';
                $clean['multiple'] = (int) ($field['multiple'] ?? 1);
                if ($clean['post_type'] === 'custom') {
                    $clean['choices'] = $field['choices'] ?? '';
                }
            }

            if ($conditions = self::conditions($field['conditions'] ?? null)) {
                $clean['conditions'] = $conditions;
            }

            // Thiết lập thêm, để trống thì không lưu
            if (!empty($field['required']) && in_array($type, self::SETTINGS['required'], true)) {
                $clean['required'] = 1;
            }
            foreach (['instructions', 'default', 'min', 'max'] as $setting) {
                if (in_array($type, self::SETTINGS[$setting], true) && ($field[$setting] ?? '') !== '') {
                    $clean[$setting] = $field[$setting];
                }
            }

            return $clean;
        }, array_values($input));
    }

    /**
     * Điều kiện hiển thị: danh sách nhóm, mỗi nhóm là các điều kiện [field, operator, value].
     * Bỏ điều kiện chưa chọn trường hoặc sai phép so sánh.
     */
    public static function conditions($groups): array
    {
        $clean = [];
        foreach (is_array($groups) ? $groups : [] as $rules) {
            $rules = array_filter(is_array($rules) ? $rules : [], fn ($rule) => is_array($rule)
                && is_string($rule['field'] ?? null) && $rule['field'] !== ''
                && in_array($rule['operator'] ?? null, self::OPERATORS, true));

            if ($rules) {
                $clean[] = array_map(fn ($rule) => [
                    'field'    => $rule['field'],
                    'operator' => $rule['operator'],
                    'value'    => is_scalar($rule['value'] ?? null) ? (string) $rule['value'] : '',
                ], array_values($rules));
            }
        }

        return $clean;
    }

    /**
     * Nguồn dữ liệu của trường Select, bỏ nguồn chưa có bảng (ví dụ chưa cài woocommerce)
     */
    public static function sources(): array
    {
        $tables = get_taxonomy_map();

        return array_filter(self::SOURCES, fn ($key) => $key === 'custom' || bm_has_table($tables[$key]), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Các lựa chọn của trường Select: [giá trị => nhãn]
     */
    public static function options(array $field, array $selected): array
    {
        $source = $field['post_type'] ?? 'custom';

        if ($source === 'custom') {
            // Mỗi dòng một lựa chọn: "giá trị : Nhãn", hoặc chỉ ghi nhãn
            $options = [];
            foreach (preg_split('/\R/u', (string) ($field['choices'] ?? '')) as $line) {
                if (trim($line) !== '') {
                    [$value, $label] = array_pad(array_map('trim', explode(' : ', $line, 2)), 2, null);
                    $options[$value] = $label ?? $value;
                }
            }
            return $options;
        }

        $table = get_taxonomy_map()[$source] ?? null;
        if (!$table || !bm_has_table($table)) {
            return [];
        }

        $items = $source === 'product_category' && function_exists('get_category_tree_options')
            ? array_map(fn ($item) => (object) $item, get_category_tree_options())
            : DB::table($table)->select('id', 'title')->orderBy('title')->get()->all();

        // Lọc theo ngôn ngữ của nội dung đang sửa. Mục đã chọn thì luôn giữ, để lưu lại không bị mất.
        $pageId = isset(Admin::OBJECTS[TAXONOMY]) ? PAGE_ID : 0;
        $allowed = array_column(apply_filters('acf_field_select_options', $items, $source, $pageId), 'id');

        $options = [];
        foreach ($items as $item) {
            if (in_array($item->id, $allowed) || in_array($item->id, $selected)) {
                $options[$item->id] = $item->title;
            }
        }

        return $options;
    }
}
