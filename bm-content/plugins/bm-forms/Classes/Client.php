<?php 
namespace BmContent\Plugins\BMForms\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Artisan;

class Client {

    // Biến tĩnh lưu danh sách Form xuất hiện trên trang hiện tại
    protected static $current_forms = [];

    public static function init() {            
        add_action('bm_admin_bar', [self::class, 'view_form'], 11);
        add_shortcode("bmform", [self::class, 'shortcode_form_client']);

        if (function_exists('bm_register_cron')) {
            // 1. Đăng ký Cron Job dọn dẹp file tạm vào DB
            bm_register_cron(
                'bmforms_cleanup_tmp_event',    // Hook name riêng
                'Dọn dẹp file upload tạm BMForms',      // Tên tác vụ
                'hourly',                        // Chu kỳ chạy (vd: daily hoặc hourly)
                'bm-forms'                      // Tên plugin
            );
        }

        // 2. Hook xử lý khi BẤM NGỪNG KÍCH HOẠT Plugin
        add_action('deactivate_plugin_bm-forms', function () {
            if (function_exists('bm_unregister_cron')) {
                bm_unregister_cron('bmforms_cleanup_tmp_event');
            }
        });

        // 2. Móc action xử lý vào Hook riêng
        add_action('bmforms_cleanup_tmp_event', [self::class, 'handle_cron_cleanup']);

        // 🟢 NẠP CSS & JS CÓ ĐIỀU KIỆN (Chỉ nạp khi trang có chứa shortcode [bmform])
        add_action('template_redirect', function() {
            if (self::has_form_shortcode('bmform')) {
                // 1. CSS (Priority 1 -> 5)
                bm_enqueue_style('intlTelInput', plugin_url('bm-forms/assets/frontend/css/intlTelInput.css'), true, [], 1);
                bm_enqueue_style('flatpickr', plugin_url('bm-forms/assets/frontend/css/flatpickr.min.css'), true, [], 2);
                bm_enqueue_style('dropzone', plugin_url('bm-forms/assets/frontend/css/dropzone.min.css'), true, [], 3);
                bm_enqueue_style('bmforms', plugin_url('bm-forms/assets/frontend/css/bm-forms.min.css'), true, [], 10); // CSS chính chạy sau

                // 2. JS Thư viện nạp trước (Priority 1 -> 3)
                bm_enqueue_script('intlTelInput', plugin_url('bm-forms/assets/frontend/js/intlTelInput.min.js'), true, [], 1);
                bm_enqueue_script('flatpickr', plugin_url('bm-forms/assets/frontend/js/flatpickr.js'), true, [], 2);
                bm_enqueue_script('dropzone', plugin_url('bm-forms/assets/frontend/js/dropzone.min.js'), true, [], 3);

                // 3. JS UI & Validation nạp tiếp theo (Priority 10 -> 15)
                bm_enqueue_script('bmforms-ui', plugin_url('bm-forms/assets/frontend/js/bm-form-ui.js'), true, [], 10);
                bm_enqueue_script('bmforms-validation', plugin_url('bm-forms/assets/frontend/js/bm-form-validation.js'), true, [], 15);

                // 4. JS Main Init nạp cuối cùng (Priority 20)
                bm_enqueue_script('bmforms', plugin_url('bm-forms/assets/frontend/js/bm-form.js'), true, [], 20);
            }
        });

        // ⚡ Đăng ký AJAX action submit form
        add_action('bm_ajax_bmforms_submit', function($request) {
            $formId = $request->input('form_id');
            $controller = new \BmContent\Plugins\BMForms\Controllers\FormFrontendController();
            return $controller->submit($request, $formId);
        });
    }

    public static function has_form_shortcode($shortcodeName = '') {
        // Lấy object hiện tại đang được truy vấn (Post hoặc Page)
        $queriedObject = get_queried_object();

        if (!$queriedObject || empty($queriedObject->content)) {
            return false;
        }

        if (empty($shortcodeName)) {
            // Kiểm tra xem có chứa bất kỳ shortcode nào không
            return str_contains($queriedObject->content, '[');
        }

        return str_contains($queriedObject->content, '[' . $shortcodeName);
    }

    public static function view_form() {
        $extra_menus = array(
            array(
                'title' => 'Tất cả Form',
                'route' => 'bm-forms',
            ),
            array(
                'title' => 'Add New Form',
                'route' => 'bm-forms/create',
            ),
            array(
                'title' => 'Google Sheet',
                'route' => 'bm-forms/googlesheet/connect',
            ),
            array(
                'title' => 'Cài đặt',
                'route' => 'bm-forms/settings',
            ),
        );

        echo '<li>
                <a href="'.admin_url('bm-forms').'" title="BM Forms">
                    <i class="fa-brands fa-wpforms"></i>
                    <span class="title">BM Forms</span>
                </a>
                <ul class="dropdown-menu" style="display: none;">';
                    
                    // 1. Hiển thị danh sách các Form động dạng Menu Cấp 1 -> Cấp 2
                    if (!empty(self::$current_forms)) {
                        foreach (self::$current_forms as $form) {
                            $linkEdit = admin_url('bm-forms', 'edit', $form->id);
                            $linkView = admin_url('bm-forms', 'entries', $form->id);

                            echo '<li class="has-submenu">
                                    <a href="' . e($linkEdit) . '">' . e($form->title) . '</a>
                                    <ul class="dropdown-submenu">
                                        <li>
                                            <a href="' . e($linkEdit) . '"><i class="fa-solid fa-pen-to-square"></i> Chỉnh sửa Form</a>
                                        </li>
                                        <li>
                                            <a href="' . e($linkView) . '"><i class="fa-solid fa-list"></i> Xem danh sách Entries</a>
                                        </li>
                                    </ul>
                                </li>';
                        }

                        // Gạch phân cách giữa Form động và Menu tĩnh
                        echo '<li class="dropdown-divider"></li>';
                    }

                    // 2. Danh sách Menu tĩnh luôn luôn hiện phía dưới
                    foreach ($extra_menus as $menu) {
                        $link = admin_url($menu['route']);
                        echo '<li>
                                <a href="' . e($link) . '">' . e($menu['title']) . '</a>
                            </li>';
                    }

        echo '  </ul>
            </li>';
    }

    /**
     * Hàm gọi Artisan command dọn dẹp file tạm khi hook bmforms_cleanup_tmp_event được kích hoạt
     */
    public static function handle_cron_cleanup() {
        Artisan::call('bmforms:cleanup-tmp');
    }

    public static function shortcode_form_client($attrs) {
        if (empty($attrs['id'])) return '<p>Thiếu ID Form</p>';

        $form = \BmContent\Plugins\BMForms\Models\FormModel::find($attrs['id']);
        if (!$form) return '<p>Form không tồn tại.</p>';

        // Đánh dấu Form xuất hiện trên trang
        self::$current_forms[$form->id] = $form;

        $showTitle = !isset($attrs['show_title']) || $attrs['show_title'] !== 'false';
            
        config(['bm_no_cache' => true]);

        return view('bm-forms::frontend._form', [
            'form' => $form,
            'showTitle' => $showTitle
        ])->render();
    }
}