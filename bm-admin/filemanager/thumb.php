<?php
/**
 * Trả về thumbnail WebP của ảnh trong uploads/ (tạo ở lần gọi đầu tiên).
 * URL do api.php sinh ra: thumb.php?f=<đường dẫn ảnh>&v=<phiên bản file>
 */
define('BM_MEDIA_ACCESS', true);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/config/validate_cookie.php';

// Cảnh báo PHP in ra sẽ làm hỏng dữ liệu ảnh
ini_set('display_errors', 0);

validate_fm_cookie();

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
