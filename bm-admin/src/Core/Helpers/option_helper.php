<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Cache;
use BmAdmin\Modules\Options\Models\OptionsModel;
use Illuminate\Support\Facades\Schema;

/* =========================================================================
 *  HELPER SERIALIZE & UNSERIALIZE
 * ========================================================================= */

if (!function_exists('maybe_serialize')) {
    function maybe_serialize($data) {
        if (is_null($data)) {
            return '';
        }

        if (is_array($data) || is_object($data)) {
            return json_encode($data, JSON_UNESCAPED_UNICODE);
        }

        return $data;
    }
}

if (!function_exists('maybe_unserialize')) {
    function maybe_unserialize($data) {
        if (!is_string($data) || is_numeric($data)) {
            return $data;
        }

        $decoded = json_decode($data, true);
        return (json_last_error() === JSON_ERROR_NONE) ? $decoded : $data;
    }
}

/* =========================================================================
 *  WORDPRESS ALLOPTIONS PRELOADER (LƯU VÀO MEMORY TRONG 1 REQUEST)
 * ========================================================================= */

if (!function_exists('bm_options_ready')) {
    /**
     * Bảng bm_options đã có chưa. Chỉ nhớ khi đã có, nên lúc cài đặt vẫn nhận ra bảng vừa tạo.
     */
    function bm_options_ready(): bool {
        static $ready = false;

        return $ready = $ready || Schema::hasTable('bm_options');
    }
}

if (!function_exists('wp_load_alloptions')) {
    /**
     * Tải toàn bộ autoload options vào Memory (Giống wp_load_alloptions trong WP)
     */
    function &wp_load_alloptions(): array {
        static $alloptions = null;

        if ($alloptions === null) {
            // Nếu chưa có bảng bm_options thì trả về mảng rỗng ngay, không query DB
            if (!bm_options_ready()) {
                $empty = [];
                return $empty;
            }

            // Lấy từ Laravel Cache hoặc DB (1 Query duy nhất cho toàn bộ autoload options)
            $alloptions = Cache::rememberForever('all_autoload_options', function () {
                return OptionsModel::where('autoload', 'yes')
                    ->pluck('option_value', 'option_name')
                    ->toArray();
            });
        }

        return $alloptions;
    }
}

if (!function_exists('wp_notoptions_store')) {
    /**
     * Mảng lưu trữ các key KHÔNG tồn tại trong request (Giống $notoptions trong WP)
     */
    function &wp_notoptions_store(): array {
        static $notoptions = [];
        return $notoptions;
    }
}

/* =========================================================================
 *  FUNCTIONS OPTION (LOGIC WORDPRESS CORE)
 * ========================================================================= */

if (!function_exists('get_option')) {
    function get_option($key, $default = null)
    {
        if (empty($key)) {
            return $default;
        }

        // 🟢 BỔ SUNG: Nếu chưa có bảng bm_options trong DB thì trả về $default ngay, không query DB
        if (!bm_options_ready()) {
            return $default;
        }

        // 1. WordPress Pre-Filter Hook
        if (function_exists('apply_filters')) {
            $pre = apply_filters("pre_option_{$key}", null);
            if ($pre !== null) {
                return $pre;
            }
        }

        $alloptions = &wp_load_alloptions();
        $notoptions = &wp_notoptions_store();

        // 2. Tìm trong Autoload Options (RAM Memory)
        if (array_key_exists($key, $alloptions)) {
            $value = maybe_unserialize($alloptions[$key]);
            return function_exists('apply_filters') ? apply_filters("option_{$key}", $value) : $value;
        }

        // 3. Nếu đã biết key này KHÔNG tồn tại trong request này -> Trả về mặc định ngay
        if (array_key_exists($key, $notoptions)) {
            return function_exists('apply_filters') ? apply_filters("default_option_{$key}", $default) : $default;
        }

        // 4. Nếu là option không autoload (`autoload = 'no'`), lấy lẻ từ Cache/DB
        $value = Cache::get("option_{$key}");

        if ($value === null) {
            $option = OptionsModel::where('option_name', $key)->first();

            if (!$option) {
                // 5. Không có trong DB
                $notoptions[$key] = true;
                return function_exists('apply_filters') ? apply_filters("option_{$key}", $default) : $default;
            }

            $value = $option->option_value;
            if ($value !== null) {
                Cache::forever("option_{$key}", $value);
            }
        }

        $value = maybe_unserialize($value);

        // 6. WordPress Post-Filter Hook
        return function_exists('apply_filters') ? apply_filters("option_{$key}", $value) : $value;
    }
}

if (!function_exists('add_option')) {
    function add_option($key, $value, $autoload = 'yes')
    {
        if (empty($key)) {
            return false;
        }

        // Kiểm tra xem key đã tồn tại trong DB chưa
        if (option_exists($key)) {
            return false;
        }

        $serializedValue = maybe_serialize($value);

        $created = OptionsModel::create([
            'option_name'  => $key,
            'option_value' => $serializedValue,
            'autoload'     => ($autoload === 'no' || $autoload === false) ? 'no' : 'yes',
        ]);

        if ($created) {
            $alloptions = &wp_load_alloptions();
            $notoptions = &wp_notoptions_store();

            // Xóa key khỏi danh sách không tồn tại
            unset($notoptions[$key]);

            // Cập nhật Cache & Memory
            if ($autoload !== 'no' && $autoload !== false) {
                $alloptions[$key] = $serializedValue;
                Cache::forever('all_autoload_options', $alloptions);
            } else {
                Cache::forever("option_{$key}", $serializedValue);
            }

            return true;
        }

        return false;
    }
}

if (!function_exists('update_option')) {
    function update_option($key, $value, $autoload = null)
    {
        if (empty($key)) {
            return false;
        }

        $oldValue = get_option($key, '__OPTION_NOT_FOUND__');

        // Nếu option chưa tồn tại -> Tự động chuyển sang add_option
        if ($oldValue === '__OPTION_NOT_FOUND__') {
            return add_option($key, $value, $autoload ?? 'yes');
        }

        // Nếu giá trị không đổi -> Không update DB
        if ($value === $oldValue && $autoload === null) {
            return false;
        }

        $serializedValue = maybe_serialize($value);
        $updateData = ['option_value' => $serializedValue];

        if ($autoload !== null) {
            $updateData['autoload'] = ($autoload === 'no' || $autoload === false) ? 'no' : 'yes';
        }

        OptionsModel::where('option_name', $key)->update($updateData);

        // Cập nhật Cache & Memory
        $alloptions = &wp_load_alloptions();
        $notoptions = &wp_notoptions_store();

        unset($notoptions[$key]);

        // Không truyền $autoload thì giữ nguyên nhóm hiện tại của option
        $wasAutoload = array_key_exists($key, $alloptions);
        $isAutoload  = $autoload === null ? $wasAutoload : ($updateData['autoload'] === 'yes');

        if ($isAutoload) {
            $alloptions[$key] = $serializedValue;
            Cache::forget("option_{$key}");
        } else {
            unset($alloptions[$key]);
            Cache::forever("option_{$key}", $serializedValue);
        }

        if ($isAutoload || $wasAutoload) {
            Cache::forever('all_autoload_options', $alloptions);
        }

        return true;
    }
}

if (!function_exists('delete_option')) {
    function delete_option($key)
    {
        if (empty($key)) {
            return false;
        }

        $deleted = OptionsModel::where('option_name', $key)->delete();

        if ($deleted) {
            $alloptions = &wp_load_alloptions();
            $notoptions = &wp_notoptions_store();

            // Cập nhật Memory & Cache
            unset($alloptions[$key]);
            $notoptions[$key] = true;

            Cache::forever('all_autoload_options', $alloptions);
            Cache::forget("option_{$key}");

            return true;
        }

        return false;
    }
}

if (!function_exists('option_exists')) {
    function option_exists($key)
    {
        if (empty($key)) {
            return false;
        }

        $alloptions = &wp_load_alloptions();
        $notoptions = &wp_notoptions_store();

        // 1. Check trong Autoload Options
        if (array_key_exists($key, $alloptions)) {
            return true;
        }

        // 2. Check trong danh sách chắc chắn không tồn tại
        if (array_key_exists($key, $notoptions)) {
            return false;
        }

        // 3. Nếu chưa có thông tin trong RAM -> Hỏi thẳng DB
        $exists = OptionsModel::where('option_name', $key)->exists();

        if (!$exists) {
            $notoptions[$key] = true;
        }

        return $exists;
    }
}

    use Illuminate\Support\Facades\Session;
    use Illuminate\Support\MessageBag;

    if (!function_exists('bm_admin_notice')) {
        function bm_admin_notice()
        {
            $html = '';

            // Thông báo chung
            if (Session::has('notice')) {
                $html .= '<div class="bm-admin-notice">
                            <div class="bm-admin-notice__content">' . e(Session::get('notice')) . '</div>
                            <button class="notice-dismiss" type="button"></button>
                        </div>';
            }

            // Thành công
            if (Session::has('success')) {
                $html .= '<div class="bm-admin-notice notice-success">
                            <div class="bm-admin-notice__content">' . e(Session::get('success')) . '</div>
                            <button class="notice-dismiss" type="button"></button>
                        </div>';
            }

            // Lỗi custom
            if (Session::has('error')) {
                $html .= '<div class="bm-admin-notice notice-error">
                            <div class="bm-admin-notice__content">' . e(Session::get('error')) . '</div>
                            <button class="notice-dismiss" type="button"></button>
                        </div>';
            }

            // Kết quả tìm kiếm
            if (Session::has('search')) {
                $html .= '<div class="bm-admin-notice notice-success">
                            <div class="bm-admin-notice__content">Kết quả tìm kiếm: ' . e(Session::get('search')) . '</div>
                            <button class="notice-dismiss" type="button"></button>
                        </div>';
            }

            // Lỗi validate
            if ($errors = session('errors')) {
                /** @var MessageBag $errors */
                foreach ($errors->all() as $error) {
                    $html .= '<div class="bm-admin-notice notice-error">
                                <div class="bm-admin-notice__content">' . e($error) . '</div>
                                <button class="notice-dismiss" type="button"></button>
                            </div>';
                }
            }

            return $html;
        }
    }

    if (!function_exists('getContentStates')) {
        function getContentStates($item, $type = 'page')
        {
            $states = [];

            // Trạng thái chung
            switch ($item->status ?? null) {
                case 'draft':
                    $states[] =  __('admin::global.draft-state');
                    break;
                case 'pending':
                    $states[] =  __('admin::global.Chờ duyệt');
                    break;
                case 'future':
                    $states[] =  __('admin::global.Đã hẹn giờ');
                    break;
                case 'publish':
                    if(!empty($item->post_password)) {
                        $states[] =  __('admin::global.Bảo vệ bằng mật khẩu');
                    }
                    break;
            }

            // Xử lý riêng cho từng loại nội dung
            switch ($type) {
                case 'page':
                    if (get_option('show_on_front') === 'page') {
                        $homePageId = get_option('page_on_front');
                        if ($item->id == $homePageId) {
                            $states[] = 'Trang chủ';
                        }
                    }

                    // Theo slug (tùy chọn)
                    if ($item->slug === 'gio-hang') {
                        $states[] = 'Trang Giỏ hàng';
                    } elseif ($item->slug === 'danh-muc-san-pham') {
                        $states[] = 'Trang Cửa hàng';
                    } elseif ($item->slug === 'xac-nhan-don-hang') {
                        $states[] = 'Trang Thanh toán';
                    }
                    break;

                case 'post':
                   
                    break;

                case 'product':
                    // Trạng thái kho hàng
                    if (!empty($item->stock_status) && $item->stock_status === 'outofstock') {
                        $states[] = 'Hết hàng';
                    }
                    break;
            }

            return $states;
        }
    }

    if (!function_exists('bm_admin_menu')) {
        function bm_admin_menu() {
            // 1. Chỉ query Database đúng 1 lần duy nhất lấy toàn bộ menu active
            $allMenus = DB::table('bm_sidebars')
                ->where('active', 1)
                ->orderBy('menu_order')
                ->get();

            // 2. Tách menu cha và menu con bằng PHP
            $parents = $allMenus->whereNull('parent_id');
            $childrenGrouped = $allMenus->whereNotNull('parent_id')->groupBy('parent_id');

            $data = [];
            foreach ($parents as $menu) {
                // Gán danh sách menu con nếu có
                $menu->children = isset($childrenGrouped[$menu->id]) 
                    ? $childrenGrouped[$menu->id]->toArray() 
                    : [];

                $data[$menu->route] = $menu;
            }

            return apply_filters('admin_menu', $data);
        }
    }

    if (! function_exists('admin_menu_icon')) {
        function admin_menu_icon($icon)
        {
            if (empty($icon)) {
                return '';
            }

            // SVG inline
            if (is_string($icon) && str_starts_with(trim($icon), '<svg')) {
                return $icon;
            }

            // Font icon (fa, ri, bi...)
            if (is_string($icon)) {
                return '<i class="'.e($icon).'"></i>';
            }

            // Array config
            if (is_array($icon)) {
                // SVG inline
                if (!empty($icon['svg'])) {
                    return $icon['svg'];
                }

                // Image / svg file
                if (!empty($icon['img'])) {
                    return '<img src="'.e($icon['img']).'" class="menu-icon" />';
                }
            }

            return '';
        }
    }

    if (!function_exists('bm_ajax_guard')) {
        /**
         * Chặn lệnh AJAX của trang quản trị: phải là POST, đã đăng nhập và có một trong các quyền.
         * Trả về null nếu được phép, ngược lại trả về response lỗi để hàm xử lý return luôn.
         *
         * @param array $abilities Ví dụ [['post', 'create'], ['post', 'edit']]. Để trống: chỉ quản trị viên
         */
        function bm_ajax_guard(array $abilities = []): ?\Illuminate\Http\JsonResponse {
            $deny = fn (int $code, string $message) => response()->json(['success' => false, 'message' => $message], $code);

            if (!request()->isMethod('post')) {
                return $deny(405, 'Phương thức không hợp lệ.');
            }

            $user = \BmAdmin\Core\Services\BmAuth::user();
            if (!$user) {
                return $deny(401, 'Vui lòng đăng nhập lại.');
            }

            // /bm-ajax được miễn CSRF cho trang ngoài website, nên lệnh quản trị phải tự kiểm tra
            $token = request()->input('_token') ?: request()->header('X-CSRF-TOKEN');
            if (!is_string($token) || !hash_equals((string) session()->token(), $token)) {
                return $deny(419, 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.');
            }

            // Đọc vai trò từ database, vì session có thể còn giữ vai trò cũ
            $role = $user->role->role_key ?? $user->role_key;
            if ($role === 'administrator') {
                return null;
            }

            foreach ($abilities as [$module, $action]) {
                if ($role && user_can($module, $action, $role)) {
                    return null;
                }
            }

            return $deny(403, 'Bạn không có quyền thực hiện thao tác này.');
        }
    }

    if (!function_exists('user_can')) {
        function user_can($module, $action = 'index', $role = null): bool {
            return app(\BmAdmin\Core\Middleware\CheckPermissionMiddleware::class)->userCan($module, $action, $role);
        }
    }
