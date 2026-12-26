<?php
/**
 * Trả về thumbnail WebP của ảnh trong uploads/ (tạo ở lần gọi đầu tiên).
 * URL do api.php sinh ra: thumb.php?f=<đường dẫn ảnh>&v=<phiên bản file>
 * Ảnh trong thùng rác:    thumb.php?trash=<mã>, thêm &full=1 để lấy ảnh gốc
 */
define('BM_MEDIA_ACCESS', true);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/media_index.php';
require_once __DIR__ . '/config/validate_cookie.php';

// Cảnh báo PHP in ra sẽ làm hỏng dữ liệu ảnh
ini_set('display_errors', 0);

validate_fm_cookie();

if (isset($_GET['trash'])) {
    $found = trash_find($_GET['trash']);
    if (!$found || !is_file($found[2]) || !is_image_file($found[2])) {
        http_response_code(404);
        exit;
    }

    $file = empty($_GET['full']) ? (get_thumbnail($found[2]) ?: $found[2]) : $found[2];
    $isSvg = strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svg';
    header('Cache-Control: private, no-cache');
    header('Content-Type: ' . ($isSvg ? 'image/svg+xml' : (string) mime_content_type($file)));
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
    header('Content-Length: ' . filesize($file));
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    exit;
}

$relPath = is_string($_GET['f'] ?? null) ? sanitize_path($_GET['f']) : '';
$source = get_real_path($relPath);

if ($relPath === '' || !is_file($source)) {
    http_response_code(404);
    exit;
}

$thumb = get_thumbnail($source);

if (!$thumb) {
    // Không tạo được thumbnail -> dùng ảnh gốc
    header('Cache-Control: no-store');
    header('Location: ' . BASE_URL . '/' . implode('/', array_map('rawurlencode', explode('/', $relPath))));
    exit;
}

// Chỉ cache dài hạn khi URL đúng phiên bản hiện tại của file
$isCurrent = ($_GET['v'] ?? '') === thumb_version($source);
header('Cache-Control: ' . ($isCurrent ? 'private, max-age=31536000, immutable' : 'no-cache'));
header('Content-Type: image/webp');
header('Content-Length: ' . filesize($thumb));
header('X-Content-Type-Options: nosniff');
readfile($thumb);
