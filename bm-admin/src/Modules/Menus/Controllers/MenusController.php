<?php
namespace BmAdmin\Modules\Menus\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Modules\Menus\Classes\NavMenu;
use Illuminate\Http\Request;

class MenusController extends BaseController
{
    /** Tab "Sửa menu" và "Quản lý vị trí" */
    public function index(Request $request)
    {
        NavMenu::ensureColumns();

        $lang        = $this->lang($request);
        $menus       = NavMenu::all($lang);
        $assignments = NavMenu::assignments($lang, $menus);

        $data = [
            'lang'        => $lang,
            'menus'       => $menus,
            'locations'   => NavMenu::locations(),
            'assignments' => $assignments,
        ];

        if ($request->input('tab') === 'locations') {
            return view('menus::locations', $data);
        }

        // ?menu=0 là màn hình tạo menu mới; ?location=... là liên kết kiểu cũ
        $current = (string) $request->input('menu', $assignments[$request->input('location')] ?? '');
        if ($current !== '0' && !isset($menus[$current])) {
            $current = (string) (current(array_filter($assignments)) ?: array_key_first($menus) ?? '0');
        }

        $types   = NavMenu::types();
        $sources = [];
        foreach (array_keys($types) as $type) {
            $sources[$type] = NavMenu::browse($type, $lang);
        }

        return view('menus::index', $data + [
            'current'      => $current,
            'isNew'        => $current === '0',
            'types'        => $types,
            'sources'      => $sources,
            'items'        => $current === '0' ? [] : NavMenu::items($current, $lang),
            'useLocation'  => (string) $request->input('use_location', ''),
            'folderUpload' => get_folder_upload(),
        ]);
    }

    /** Danh sách nội dung ở cột trái (AJAX) */
    public function items(Request $request)
    {
        $this->authorizeMenu($request, 'index', false);

        $type = (string) $request->input('type');
        abort_unless(isset(NavMenu::types()[$type]), 404);

        $keyword = trim((string) $request->input('s', ''));
        $tab     = $request->input('tab') === 'search' ? 'search' : 'all';
        if ($tab === 'search' && $keyword === '') {
            return response()->json(['pages' => 1, 'page' => 1, 'items' => []]);
        }

        return response()->json(
            NavMenu::browse($type, $this->lang($request), $tab, $keyword, max(1, (int) $request->input('page', 1)))
        );
    }

    /** Tạo menu mới */
    public function store(Request $request)
    {
        $this->authorizeMenu($request, 'create');

        $lang = $this->lang($request);
        $name = $this->validName($request, $lang);
        $key  = NavMenu::create($name, $lang);
        $this->saveSettings($request, $key, $lang, $name);

        return $this->back($key, $lang, "Đã tạo menu “{$name}”.");
    }

    /** Lưu menu: tên, cấu trúc, cài đặt */
    public function update(Request $request)
    {
        $this->authorizeMenu($request, 'edit');

        $lang = $this->lang($request);
        $key  = (string) $request->input('menu');
        abort_unless(isset(NavMenu::all($lang)[$key]), 404, 'Menu không tồn tại.');

        // Cấu trúc gửi lên trong một trường JSON duy nhất để không vướng max_input_vars của PHP
        $items = json_decode((string) $request->input('menu_data'), true);
        if (!is_array($items)) {
            return $this->back($key, $lang, 'Dữ liệu menu không hợp lệ, chưa lưu thay đổi nào.', 'error');
        }

        // Lưu cấu trúc trước, để tên không hợp lệ cũng không làm mất phần vừa sắp xếp
        NavMenu::ensureColumns();
        NavMenu::saveItems($key, $lang, $items);
        $name = $this->validName($request, $lang, $key);
        $this->saveSettings($request, $key, $lang, $name);

        return $this->back($key, $lang, "Đã cập nhật menu “{$name}”.");
    }

    /** Xóa cả menu */
    public function delete(Request $request)
    {
        $this->authorizeMenu($request, 'delete');

        $lang  = $this->lang($request);
        $key   = (string) $request->input('menu');
        $menus = NavMenu::all($lang);
        abort_unless(isset($menus[$key]), 404, 'Menu không tồn tại.');

        NavMenu::delete($key, $lang);
        do_action('bm_update_nav_menu', $key, $lang);

        return $this->back(null, $lang, "Đã xóa menu “{$menus[$key]['name']}”.");
    }

    /** Lưu tab "Quản lý vị trí" */
    public function locations(Request $request)
    {
        $this->authorizeMenu($request, 'edit');

        $lang  = $this->lang($request);
        $menus = NavMenu::all($lang);
        $input = (array) $request->input('menu_locations', []);

        $map = [];
        foreach (array_keys(NavMenu::locations()) as $location) {
            $key = (string) ($input[$location] ?? '');
            $map[$location] = isset($menus[$key]) ? $key : '';
        }
        NavMenu::assign($lang, $map);
        do_action('bm_update_nav_menu', null, $lang);

        return redirect(admin_url('menus', '', ['tab' => 'locations', 'lang' => $lang]))
            ->with('success', 'Đã cập nhật vị trí menu.');
    }

    protected function saveSettings(Request $request, string $key, string $lang, string $name): void
    {
        NavMenu::put($key, $lang, $name, $request->boolean('auto_add'));

        // Tích vị trí: gán menu này (thay menu cũ); bỏ tích: chỉ gỡ nếu đang là menu này
        $checked = (array) $request->input('menu_locations', []);
        $map     = [];
        foreach (NavMenu::assignments($lang) as $location => $assigned) {
            if (in_array($location, $checked, true)) {
                $map[$location] = $key;
            } elseif ($assigned === $key) {
                $map[$location] = '';
            }
        }
        NavMenu::assign($lang, $map);

        do_action('bm_update_nav_menu', $key, $lang);
    }

    protected function validName(Request $request, string $lang, ?string $key = null): string
    {
        $taken = collect(NavMenu::all($lang))->except([$key])->pluck('name')->map(fn ($name) => mb_strtolower($name));

        $request->merge(['menu_name' => trim((string) $request->input('menu_name'))]);
        $request->validate([
            'menu_name' => ['required', 'string', 'max:100', function ($attribute, $value, $fail) use ($taken) {
                if ($taken->contains(mb_strtolower($value))) {
                    $fail("Tên menu “{$value}” đã được dùng. Vui lòng chọn tên khác.");
                }
            }],
        ], ['menu_name.required' => 'Vui lòng nhập tên menu.', 'menu_name.max' => 'Tên menu tối đa 100 ký tự.']);

        return $request->input('menu_name');
    }

    /** CheckPermissionMiddleware không kiểm tra store/update nên phải tự kiểm tra ở đây */
    protected function authorizeMenu(Request $request, string $action, bool $write = true): void
    {
        abort_if($write && !$request->isMethod('post'), 405);
        abort_unless(session('user_role') === 'administrator' || user_can('menus', $action), 403, 'Bạn không có quyền thực hiện thao tác này.');
    }

    protected function lang(Request $request): string
    {
        $lang = (string) ($request->input('lang') ?: session('bm_admin_lang', ''));

        return preg_match('/^[a-z]{2}([_-][a-z]{2,4})?$/i', $lang) ? $lang : 'vi';
    }

    protected function back(?string $key, string $lang, string $message, string $type = 'success')
    {
        return redirect(admin_url('menus', '', array_filter(['menu' => $key, 'lang' => $lang])))->with($type, $message);
    }
}
