<?php
namespace BmContent\Plugins\BmCustomFields\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmCustomFields\Classes\ACFTableHook;
use BmContent\Plugins\BmCustomFields\Classes\Admin;
use BmContent\Plugins\BmCustomFields\Classes\Fields;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BmCFController extends Controller
{
    const OPTION_PAGES = [
        'option_page/general-settings' => 'Cấu hình chung (Option Page)',
        'option_page/footer-settings'  => 'Cấu hình Footer (Option Page)',
    ];

    public function index(Request $request)
    {
        // 1. Xử lý xóa hàng loạt (Bulk Delete)
        if ($request->isMethod('post')) {
            $ids = $request->input('ids', []);
            $action = $request->input('action');

            if ($action === 'delete' && !empty($ids)) {
                DB::table('bm_cf_groups')->whereIn('id', $ids)->delete();
                return redirect(admin_url(SCREEN_ID))->with('success', 'Đã xóa các nhóm cấu hình đã chọn.');
            }
        }

        // 2. Lấy danh sách, sắp xếp theo cột đang bấm
        $orderby = $request->query('orderby');
        $sorted = in_array($orderby, ['title', 'field_type', 'updated_at'], true);

        $acfItems = DB::table('bm_cf_groups')
            ->select('id', 'title', 'field_type', 'status', 'updated_at')
            ->orderBy($sorted ? $orderby : 'updated_at', $sorted && $request->query('order') !== 'desc' ? 'asc' : 'desc')
            ->paginate(20)
            ->withQueryString();

        ACFTableHook::init();

        return view('bm-custom-fields::admin.index', compact('acfItems'));
    }

    public function create()
    {
        return $this->form((object) ['id' => null, 'title' => '', 'field_type' => '', 'fields' => '', 'status' => 1]);
    }

    public function edit($id)
    {
        return $this->form(DB::table('bm_cf_groups')->where('id', $id)->firstOrFail());
    }

    public function store(Request $request)
    {
        DB::table('bm_cf_groups')->insert($this->validated($request) + [
            'author_id'  => session('user_id') ?? 1, // Fallback về 1 nếu chưa có session
            'created_at' => now(),
        ]);

        return redirect(admin_url(PAGENOW))->with('success', 'Tạo nhóm cấu hình Layout thành công.');
    }

    public function update(Request $request, $id)
    {
        if (!DB::table('bm_cf_groups')->where('id', $id)->exists()) {
            return redirect(admin_url(PAGENOW))->withErrors('Không tìm thấy nhóm cấu hình.');
        }

        DB::table('bm_cf_groups')->where('id', $id)->update($this->validated($request, $id));

        return redirect(admin_url(PAGENOW, 'edit', $id))->with('success', 'Cập nhật cấu hình Layout thành công.');
    }

    /**
     * Form dùng chung cho Tạo và Sửa. Nhập lỗi thì hiện lại những gì đã gõ.
     */
    private function form($group)
    {
        $group->title = old('title', $group->title);
        $group->field_type = old('template', $group->field_type);
        $group->status = (int) old('status', $group->status);
        $fields = array_values((array) old('fields', Fields::decode($group->fields)));

        $templates = [
            'Page Templates'         => bm_get_available_templates()->all(),
            'Nội dung khác'          => array_filter(
                array_diff_key(Admin::OBJECTS, ['page' => 1]),
                fn ($type) => bm_has_table(get_taxonomy_map()[$type]), // bỏ sản phẩm khi chưa cài woocommerce
                ARRAY_FILTER_USE_KEY
            ),
            'Hệ Thống Option Pages'  => self::OPTION_PAGES,
        ];
        // Template của nhóm không có trong giao diện đang dùng thì vẫn giữ để không bị đổi khi lưu
        if ($group->field_type && !isset(array_merge(...array_values($templates))[$group->field_type])) {
            $templates['Không có trong giao diện đang dùng'] = [$group->field_type => $group->field_type];
        }

        return view('bm-custom-fields::admin.form', compact('group', 'fields', 'templates') + ['sources' => Fields::sources()]);
    }

    /**
     * Kiểm tra form Tạo / Sửa, trả về các cột cần lưu
     */
    private function validated(Request $request, $id = null): array
    {
        $key = ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]+$/'];

        // Thiết lập thêm, giống nhau ở trường và trường con
        $settings = fn ($prefix) => [
            "$prefix.editor_mode"  => 'nullable|in:full,short',
            "$prefix.conditions"   => 'nullable|array',
            "$prefix.required"     => 'nullable|in:1',
            "$prefix.instructions" => 'nullable|string|max:255',
            "$prefix.default"      => 'nullable|string',
            "$prefix.min"          => 'nullable|numeric',
            "$prefix.max"          => 'nullable|numeric',
        ];

        $request->validate($settings('fields.*') + $settings('fields.*.sub_fields.*') + [
            'title'    => 'required|string|max:255',
            'status'   => 'required|in:0,1',
            'template' => ['required', 'string', 'max:50', function ($attribute, $value, $fail) use ($request, $id) {
                if ((int) $request->input('status') !== 1) return;

                $other = DB::table('bm_cf_groups')->where('field_type', $value)->where('status', 1)
                    ->when($id, fn ($query) => $query->where('id', '!=', $id))->first();
                if ($other) {
                    $fail('Template này đã có nhóm "' . $other->title . '" đang bật. Hãy thêm trường vào nhóm đó, hoặc tạm ngưng một trong hai nhóm.');
                }
            }],
            'fields'                => 'nullable|array',
            'fields.*.label'        => 'required|string|max:255',
            'fields.*.key'          => [...$key, 'distinct'],
            'fields.*.type'         => ['required', Rule::in(array_keys(Fields::TYPES))],
            'fields.*.placement'    => 'nullable|in:top,left',
            'fields.*.post_type'    => ['nullable', Rule::in(array_keys(Fields::SOURCES))],
            'fields.*.choices'      => 'nullable|string',
            'fields.*.multiple'     => 'nullable|in:0,1',
            'fields.*.sub_fields'   => ['nullable', 'array', function ($attribute, $value, $fail) {
                $keys = array_column((array) $value, 'key');
                if (count($keys) !== count(array_unique($keys))) {
                    $fail('Các trường con trong cùng một bộ lặp không được trùng key.');
                }
            }],
            'fields.*.sub_fields.*.label'       => 'required|string|max:255',
            'fields.*.sub_fields.*.key'         => $key,
            'fields.*.sub_fields.*.type'        => ['required', Rule::in(Fields::SUB_TYPES)],
        ], [
            'numeric'              => 'Giá trị nhỏ nhất và lớn nhất phải là số.',
            'title.required'       => 'Chưa nhập tên nhóm cấu hình.',
            'template.required'    => 'Chưa chọn nơi áp dụng.',
            'fields.*.label.required' => 'Có trường chưa nhập nhãn.',
            'fields.*.key.required'   => 'Có trường chưa nhập key.',
            'fields.*.key.regex'      => 'Key ":input" không hợp lệ, chỉ dùng chữ không dấu, số, dấu _ và -.',
            'fields.*.key.distinct'   => 'Key ":input" bị trùng, mỗi trường cần một key riêng.',
            'fields.*.sub_fields.*.label.required' => 'Có trường con chưa nhập nhãn.',
            'fields.*.sub_fields.*.key.required'   => 'Có trường con chưa nhập key.',
            'fields.*.sub_fields.*.key.regex'      => 'Key ":input" không hợp lệ, chỉ dùng chữ không dấu, số, dấu _ và -.',
        ]);

        return [
            'title'      => $request->input('title'),
            'field_type' => $request->input('template'),
            'fields'     => json_encode(Fields::config($request->input('fields') ?? []), JSON_UNESCAPED_UNICODE),
            'status'     => (int) $request->input('status'),
            'updated_at' => now(),
        ];
    }

    public function delete($id)
    {
        $deleted = DB::table('bm_cf_groups')->where('id', $id)->delete();

        if ($deleted) {
            return redirect(admin_url(PAGENOW))->with('success', 'Đã xóa nhóm cấu hình thành công.');
        }

        return redirect(admin_url(PAGENOW))->withErrors('Không thể xóa. Bản ghi không tồn tại.');
    }
}
