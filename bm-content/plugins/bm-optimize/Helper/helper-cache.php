<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;

// ==========================================
// Hàm kiểm tra Gzip compression và Browser static file caching được bật hay chưa
// ==========================================

function bm_is_compression_enabled()
{
    // 1. Kiểm tra trực tiếp qua biến SERVER nếu Nginx/Apache đã bật
    if (isset($_SERVER['HTTP_ACCEPT_ENCODING'])) {
        if (str_contains($_SERVER['HTTP_ACCEPT_ENCODING'], 'br')) return 'brotli';
        if (str_contains($_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip')) return 'gzip';
    }

    // 2. Chỉ cURL nội bộ khi thực sự cần thiết và giảm Timeout xuống 2s
    $ch = curl_init(url('/'));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_TIMEOUT        => 2, // Đổi từ 5s xuống 2s để tránh nghẽn worker
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_SSL_VERIFYPEER => false, // Bỏ qua SSL check nếu chạy local
        CURLOPT_HTTPHEADER     => ['Accept-Encoding: gzip, deflate, br'],
    ]);

    $result = curl_exec($ch);
    curl_close($ch);

    if (!$result) return false;

    $lowerResult = strtolower($result);
    if (str_contains($lowerResult, 'content-encoding: br')) return 'brotli';
    if (str_contains($lowerResult, 'content-encoding: gzip')) return 'gzip';

    return false;
}

function bm_asset_has_cache($url)
{
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_FOLLOWLOCATION => true, // Đề phòng link asset cũng bị redirect
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        CURLOPT_CUSTOMREQUEST  => 'GET', 
    ]);

    $headers = curl_exec($ch);
    curl_close($ch);

    if (!$headers) {
        return false;
    }

    $lowerHeaders = strtolower($headers);

    if (preg_match('/cache-control\s*:\s*.*max-age\s*=\s*([1-9]\d*)/i', $lowerHeaders) 
        || str_contains($lowerHeaders, 'expires:')) {
        return true;
    }

    return false;
}

function bm_browser_cache_enabled()
{
    $ch = curl_init(url('/'));

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_FOLLOWLOCATION => true, // <<< THÊM DÒNG NÀY: Để vượt qua 302 và lấy đúng HTML trang chủ
        CURLOPT_MAXREDIRS      => 5,    // <<< THÊM DÒNG NÀY
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1, // <<< THÊM DÒNG NÀY
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8'
        ],
    ]);

    $html = curl_exec($ch);
    curl_close($ch);

    if (!$html) {
        return false;
    }

    // Regex quét các link tĩnh: CSS, JS, Ảnh
    preg_match_all('/<(?:link|script|img)[^>]+(?:href|src)=["\']([^"\']+)["\']/i', $html, $matches);

    if (empty($matches[1])) {
        return false;
    }

    foreach ($matches[1] as $asset) {
        $cleanAsset = strtok($asset, '?');

        // Chỉ check file nội bộ
        if (str_starts_with($cleanAsset, 'http') && !str_starts_with($cleanAsset, url('/'))) {
            continue;
        }

        // Kiểm tra đúng định dạng file tĩnh
        if (!preg_match('/\.(css|js|png|jpg|jpeg|webp|svg|woff2)$/i', $cleanAsset)) {
            continue;
        }

        $assetUrl = str_starts_with($asset, 'http') ? $asset : url($asset);

        if (bm_asset_has_cache($assetUrl)) {
            return true;
        }
    }

    return false;
}

// ==========================================
// 1. TỐI ƯU CÁC HÀM TẠO VÀ XỬ LÝ CACHE PAGE
// ==========================================

function bm_page_cache_enabled() {
    return get_option('bm_optimaze_cache_enable') == 1;
}

function bm_page_cache_dir() {
    return storage_path('bm-cache/pages');
}

/**
 * Vá lỗi: Thêm Host, Query String & Locale vào Key Cache
 */
function bm_page_cache_key(Request $request) {
    // Lấy nguyên vẹn URI từ $_SERVER để giữ nguyên dấu "/" ở cuối (nếu có)
    $requestUri = $_SERVER['REQUEST_URI'] ?? $request->getRequestUri();
    $urlPath = parse_url($requestUri, PHP_URL_PATH);
    
    // 2. Lấy ngôn ngữ hiện tại của App (Đã qua Polylang/Laravel locale)
    $lang = app()->getLocale();

    // 3. Lấy Host (Phòng trường hợp chạy multi-site/subdomain)
    $host = $request->getHost();

    // Băm kết quả duy nhất cho mỗi ngôn ngữ và đường dẫn
    // Phân biệt rõ key giữa '/vi' và '/vi/'
    return md5($host . '_' . $lang . '_' . $urlPath);
}

function bm_page_cache_file(Request $request) {
    return bm_page_cache_dir() . '/' . bm_page_cache_key($request) . '.html';
}

function bm_clear_page_cache() {
    $path = bm_page_cache_dir();
    if (!is_dir($path)) return;

    // Dùng glob xóa nhanh toàn bộ HTML
    $files = glob($path . '/*.html');
    if ($files) {
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}

/**
 * Xóa file cache của 1 URL/Request cụ thể
 */
function bm_clear_single_page_cache(\Illuminate\Http\Request $request) {
    $file = bm_page_cache_file($request);
    
    if (file_exists($file)) {
        @unlink($file);
    }
}

/**
 * Xóa cache của 1 URL theo đường dẫn string (ví dụ: '/bai-viet-a' hoặc 'https://domain.com/bai-viet-a')
 */
function bm_clear_cache_by_url(string $url) {
    // Tạo fake request từ URL để hàm bm_page_cache_file tái tạo đúng Key MD5
    $request = \Illuminate\Http\Request::create($url, 'GET');
    bm_clear_single_page_cache($request);
}

define('BM_PAGE_CACHE_TTL', 86400); // 1 ngày

function bm_page_cache_expired($file) {
    if (!file_exists($file)) return true;

    return (time() - filemtime($file)) > BM_PAGE_CACHE_TTL;
}

if (!function_exists('bm_cache_is_excluded')) {
    function bm_cache_is_excluded(\Illuminate\Http\Request $request): bool
    {
        $rules = get_option('bm_optimaze_cache_exception_urls', '');

        if (empty($rules)) {
            return false;
        }

        $path = '/' . ltrim($request->path(), '/');
        $lines = preg_split('/\r\n|\r|\n/', $rules);

        foreach ($lines as $rule) {
            $rule = trim($rule);
            if ($rule === '') continue;

            $pattern = '#^' . str_replace('\*', '.*', preg_quote($rule, '#')) . '$#i';

            if (preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }
}
