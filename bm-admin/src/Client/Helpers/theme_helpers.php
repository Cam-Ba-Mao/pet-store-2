<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

if (!function_exists('get_template_part')) {
    /**
     * Gọi file từ thư mục template-parts (giống get_partial), không cần .php.
     */
    function get_template_part(string $relativePath, array $data = [])
    {
        $basePath = get_template_directory();
        $fullPath = $basePath . $relativePath . '.php';

        if (!file_exists($fullPath)) {
            throw new \Exception("Không tìm thấy template part: $relativePath");
        }

        extract($data);
        include $fullPath;
    }
}

if (!function_exists('get_template_directory')) {
    function get_template_directory()
    {
        $theme = 'demo';
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('bm_options')) {
                $theme = get_option('active_theme', 'demo');
            }
        } catch (\Throwable $e) {
            // Bỏ qua lỗi kết nối chớp nhoáng khi request dồn dập
        }
        $basePath = base_path("bm-content/themes/{$theme}/");
        return $basePath;
    }
}

if (!function_exists('get_template_directory_uri')) {
    /**
     * Lấy URL thư mục theme đang active (giống get_template_directory_uri của WP)
     */
    function get_template_directory_uri()
    {
        $theme = 'demo';
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('bm_options')) {
                $theme = get_option('active_theme', 'demo');
            }
        } catch (\Throwable $e) {
            // Bỏ qua lỗi kết nối chớp nhoáng khi request dồn dập
        }
        return rtrim(url('/'), '/') . "/bm-content/themes/{$theme}";
    }
}

if (!function_exists('get_header')) {
    /**
     * Gọi header từ views/theme-name/header*.php
     * Ví dụ: get_header('home') => gọi views/theme-name/header-home.php
     */
    function get_header(string $name = '', array $data = [])
    {
        $file = 'header' . ($name ? "-$name" : '');
        get_template_part($file, $data);
    }
}

if (!function_exists('get_footer')) {
    /**
     * Gọi footer từ views/theme-name/footer*.php
     * Ví dụ: get_footer('landing') => gọi views/theme-name/footer-landing.php
     */
    function get_footer(string $name = '', array $data = [])
    {
        $file = 'footer' . ($name ? "-$name" : '');
        get_template_part($file, $data);
    }
}

if (!function_exists('get_search_form')) {
    /**
     * Gọi header từ views/theme-name/header*.php
     * Ví dụ: get_search_form('home') => gọi views/theme-name/header-home.php
     */
    function get_search_form()
    {
        $args = array(
            's' => isset($_GET['s']) ? htmlspecialchars($_GET['s']) : '',
            'formAction' => home_url()
        );
        $args = apply_filters('form_search_args', $args);
        get_template_part('searchform', $args);
    }
}

if (!function_exists('body_class')) {
    function body_class()
    {   
        $bodyClass = array();
        
        // 1️⃣ Lấy trực tiếp thông tin từ Session để tối ưu hiệu năng
        $userId = session('user_id');
        $userRole = session('user_role');
        $allowed_roles = ['administrator', 'editor', 'author', 'contributor'];

        // Mặc định: Nếu có userId và thuộc role cho phép thì xem như login hợp lệ (true)
        $isLoginFully = ($userId && in_array($userRole, $allowed_roles));

        // Bắn qua filter để Plugin OTP nhảy vào kiểm tra lại trạng thái 2FA
        if (function_exists('apply_filters')) {
            $isLoginFully = apply_filters('bm_is_user_logged_in_fully', $isLoginFully, $userId);
        }

        // Kiểm tra xem user có bật admin_bar_front hay không (mặc định lấy giá trị '1' nếu chưa thiết lập)
        $adminBarFront = get_user_meta($userId, 'admin_bar_front', true);
        $showAdminBar = ($adminBarFront === '' || $adminBarFront == '1'); // Mặc định hiển thị nếu chưa lưu gì, hoặc đã bật
        
        // Áp dụng điều kiện sau khi đã qua bộ lọc của Plugin
        if ($isLoginFully && $showAdminBar && !request()->is('bm-admin*')) {
            array_push($bodyClass, 'loggin-in bm-admin-bar');
        }
        
        $bodyClass = apply_filters('body_class', $bodyClass);
        $bodyClass = implode(' ', $bodyClass);
        
        echo _stringify_attributes([
            'class' => $bodyClass
        ]);
    }
}

if (!function_exists('bm_head')) {
    function bm_head() {
        echo "<!-- BM_HEAD START -->\n";
                    
        do_action('bm_head');
        do_action('head_meta'); // Hook để chèn meta tags
        
        // 🟢 In toàn bộ CSS đã enqueue ra <head>
        bm_print_styles();
        do_action('head_link');

        // 1. Chuẩn bị dữ liệu cho bm_vars
        $bm_vars_data = [
            "ajax_url"     => url("bm-ajax"),
            "current_lang" => frontend_locale(),
        ];
        
        // 2. Cho phép các chỗ khác thêm dữ liệu vào mảng này trước khi in
        $bm_vars_data = apply_filters('bm_vars_data', $bm_vars_data);

        // 3. Đăng ký vào hàng đợi (Thay vì echo trực tiếp)
        bm_localize_script('bm-core', 'bm_vars', $bm_vars_data);

        // 4. Kích hoạt hook để in toàn bộ script đã đăng ký (bao gồm cả bm_vars)
        do_action('head_scripts'); // Hook để chèn JavaScript

        echo "<!-- BM_HEAD END -->\n";
    }
}

if (!function_exists('bm_footer')) {
    function bm_footer() {
        echo "<!-- BM_FOOTER START -->\n";

        do_action('bm_footer');

        // 🟢 In toàn bộ JS đã enqueue ra footer
        bm_print_scripts();

        $userId = session('user_id');
        $userRole = session('user_role');
        
        // Mặc định: kiểm tra role không phải subscriber
        $isLoginFully = ($userId && $userRole && $userRole !== 'subscriber');

        // Gửi qua filter để các plugin kiểm tra bổ sung (OTP, bảo mật...)
        if (function_exists('apply_filters')) {
            $isLoginFully = apply_filters('bm_is_user_logged_in_fully', $isLoginFully, $userId);
            // dd($isLoginFully);
        }

        // Kiểm tra xem user có bật admin_bar_front hay không (mặc định lấy giá trị '1' nếu chưa thiết lập)
        $adminBarFront = get_user_meta($userId, 'admin_bar_front', true);
        $showAdminBar = ($adminBarFront === '' || $adminBarFront == '1'); // Mặc định hiển thị nếu chưa lưu gì, hoặc đã bật

        // Chạy giao diện Admin Bar nếu thỏa mãn điều kiện đăng nhập VÀ user chọn hiển thị
        if ($isLoginFully && $showAdminBar && !request()->is('bm-admin*')) {
            $templatePath = base_path('bm-admin/src/Core/views/components/header-admin.php');
            if (file_exists($templatePath)) {
                include $templatePath;
            }
        }

        echo "<!-- BM_FOOTER END -->\n";
    }
}

if (!function_exists('bm_body_open')) {
    function bm_body_open() {
        /**
         * Triggered after the opening body tag.
         *
         * @since 5.2.0
         */
        do_action( 'bm_body_open' );
    }
}