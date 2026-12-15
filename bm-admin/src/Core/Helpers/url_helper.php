<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}    

// upload_url
if (!function_exists('upload_url')) {
    /**
     * @param string $filename
     * @return string|null
     */
    function upload_url($filename = '')
    {
        // Nếu không truyền filename, trả về null
        if (empty($filename)) {
            return null;
        }

        // 🌟 KIỂM TRA: Nếu là URL bên ngoài (bắt đầu bằng http:// hoặc https://) thì trả về luôn, giữ nguyên URL gốc
        if (str_starts_with($filename, 'http://') || str_starts_with($filename, 'https://')) {
            return $filename;
        }

        // Đảm bảo $filename bắt đầu bằng '/' đối với file local
        if (!str_starts_with($filename, '/')) {
            $filename = '/' . $filename;
        }

        return url('uploads' . $filename);
    }
}

// current_url
if(! function_exists('current_url'))
{
    /**
     * @param: bool $full
     */
    function current_url($full = true)
    {
        if(true === $full) {
            return request()->fullUrl();
        }
        return url()->current();
    }
}

if(! function_exists('upload_path'))
{
    /**
     * @param: string $filename
     */
    function upload_path($filename = '')
    {
        return base_path('uploads/'. $filename);
    }
}

if (!function_exists('home_url')) {
    function home_url($path = '')
    {
        $url = rtrim(url('/'), '/');
        $cleanPath = trim($path, '/');

        // Nối path cơ bản nếu có
        $url = $cleanPath ? "$url/$cleanPath" : $url;

        // Xử lý dấu / ở cuối dựa trên permalink structure chung
        if (empty($cleanPath)) {
            $finalUrl = $url . '/';
        } else {
            $structure = get_option('permalink_structure', '/%postname%/');
            $shouldHaveTrailingSlash = str_ends_with(rtrim($structure, ' '), '/');
            $finalUrl = $shouldHaveTrailingSlash ? (rtrim($url, '/') . '/') : rtrim($url, '/');
        }

        // Bắn hook ra cho các Plugin (như bm-lang) tinh chỉnh lại URL cuối cùng
        return apply_filters('home_url', $finalUrl, $path);
    }
}

if (!function_exists('bm_admin_directory_uri')) {
    function bm_admin_directory_uri($path = '')
    {
        $url = rtrim(\Illuminate\Support\Facades\URL::to('/'), '/'); // https://petstore.com
        return $url . '/bm-admin/' . ltrim($path, '/');        
    }
}