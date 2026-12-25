<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

if (!function_exists('admin_color_schemes')) {
    /**
     * Danh sách bảng màu admin: mã => [tên, các màu xem trước].
     * Giá trị màu thật nằm ở html/src/_core/styles/_themes.scss.
     */
    function admin_color_schemes(): array
    {
        return apply_filters('admin_color_schemes', [
            'default' => [
                'label'  => __('profile::profile.Mặc định'),
                'colors' => ['#1e1e1e', '#3858e9', '#7b90ff'],
            ],
            'fresh' => [
                'label'  => 'Fresh',
                'colors' => ['#1d2327', '#2c3338', '#2271b1', '#72aee6'],
            ],
        ]);
    }
}

if (!function_exists('admin_color_scheme')) {
    /**
     * Bảng màu của một người dùng (bỏ trống: người đang đăng nhập).
     */
    function admin_color_scheme($user_id = null): string
    {
        $scheme = get_user_meta($user_id ?? session('user_id'), 'admin_color', true);

        return is_string($scheme) && isset(admin_color_schemes()[$scheme]) ? $scheme : 'default';
    }
}

if (!function_exists('save_admin_color_scheme')) {
    /**
     * Lưu bảng màu, bỏ qua giá trị không có trong danh sách.
     */
    function save_admin_color_scheme($user_id, $scheme): void
    {
        if (is_string($scheme) && isset(admin_color_schemes()[$scheme])) {
            update_user_meta($user_id, 'admin_color', $scheme);
        }
    }
}
