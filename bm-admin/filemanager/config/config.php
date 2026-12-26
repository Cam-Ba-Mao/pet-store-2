<?php
# =========================================
# CHỐNG TRUY CẬP TRỰC TIẾP (Security Check)
# =========================================
if (!defined('BM_MEDIA_ACCESS')) {
    http_response_code(403);
    exit('403 Forbidden - Direct access not allowed');
}

# ==================================================
# MÔI TRƯỜNG & TIMEZONE (Environment & Debug Config)
# ==================================================
date_default_timezone_set('Asia/Ho_Chi_Minh');

// ⚠️ true: hiện lỗi PHP và BỎ QUA ĐĂNG NHẬP, ai có địa chỉ cũng xóa được file. Chỉ bật tạm trên máy của mình
define('DEBUG', false);
if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

# ==================================================
# ĐƯỜNG DẪN HỆ THỐNG & URL (Paths & URLs)
# ==================================================
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';

define('BASE_URL', $protocol . $host . '/uploads');
define('UPLOAD_DIR', dirname(__DIR__, 3) . '/uploads');
define('THUMB_DIR', dirname(__DIR__, 3) . '/cache/thumbs'); // Thumbnail tự tạo, xóa lúc nào cũng được
define('MEDIA_DATA_DIR', dirname(__DIR__, 3) . '/storage/app/media'); // Người tải lên và thùng rác (media_index.php)
define('THUMB_SIZE', 300); // Cạnh dài nhất của thumbnail (px)

# ==================================================
# BẢO MẬT & PHÂN QUYỀN (Upload & Security Settings)
# ==================================================
/**
 * Khóa kiểm tra cookie đăng nhập, tính từ APP_KEY trong .env nên mỗi website một khóa riêng.
 * Phải tính giống BmAuth::rfmSecretKey(). Thiếu APP_KEY thì không cookie nào hợp lệ.
 */
function fm_secret_key() {
    $env = (string) @file_get_contents(dirname(__DIR__, 3) . '/.env');
    $appKey = preg_match('/^APP_KEY=(.*)$/m', $env, $match) ? trim($match[1], " \t\r\"'") : '';
    return $appKey === '' ? bin2hex(random_bytes(32)) : hash_hmac('sha256', 'bm-filemanager', $appKey);
}
define('SECRET_KEY', fm_secret_key());
// Quyền xem / thêm / sửa / xóa lấy từ trang phân quyền, mục media.
// Riêng các vai trò này chỉ sửa, xóa được file do chính mình tải lên
define('OWN_FILES_ROLES', ['author', 'contributor']);
define('MAX_SIZE_UPLOAD', 10); // MB
define('DIR_PERMISSION', 0755);
define('FILE_PERMISSION', 0644);
// ⚠️ CẤU HÌNH GHI ĐÈ FILE TRÙNG TÊN:
// true  => Cho phép ghi đè lên file cũ nếu cùng tên.
// false => Tự động đổi tên file mới (ví dụ: file_1.jpg, file_2.jpg) để không mất file cũ.
define('OVERWRITE_ON_UPLOAD', false);

# ==================================================
# CẤU HÌNH PHÂN TRANG (Pagination Settings)
# ==================================================
define('ITEMS_PER_PAGE', 72);

# ==================================================
# WHITELIST MIME TYPES 
# ==================================================
/**
 * Whitelist các định dạng file được phép tải lên
 * Chuẩn hóa theo danh sách mặc định của WordPress Media Library
 */
define('ALLOWED_EXTENSIONS', [
    // 🖼️ Hình ảnh (Images)
    'jpg', 'jpeg', 'png', 'gif', 'ico', 'webp', 'avif', 'svg',

    // 📄 Tài liệu & Bảng tính (Documents & Spreadsheets)
    'pdf', 
    'doc', 'docx', 
    'ppt', 'pptx', 'pps', 'ppsx', 
    'xls', 'xlsx', 
    'odt', 'key',

    // 🎵 Âm thanh (Audio)
    'mp3', 'm4a', 'ogg', 'oga', 'wav', 'wma',

    // 🎬 Video
    'mp4', 'm4v', 'mov', 'wmv', 'avi', 'mpg', 'ogv', '3gp', '3g2'
]);

// Loại file để lọc trong giao diện (tham số type, nút Lọc)
define('FILE_TYPES', [
    'image' => ['jpg', 'jpeg', 'png', 'gif', 'ico', 'webp', 'avif', 'svg'],
    'text'  => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'pps', 'ppsx', 'xls', 'xlsx', 'odt', 'key'],
    'video' => ['mp4', 'm4v', 'mov', 'wmv', 'avi', 'mpg', 'ogv', '3gp', '3g2'],
    'audio' => ['mp3', 'm4a', 'ogg', 'oga', 'wav', 'wma'],
]);

// Whitelist Mime-Type tương ứng với từng Extension được phép
define('ALLOWED_MIME_TYPES', [
    // 🖼️ Hình ảnh
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
    'gif'  => ['image/gif'],
    'ico'  => ['image/x-icon', 'image/vnd.microsoft.icon'],
    'webp' => ['image/webp'],
    'avif' => ['image/avif'],
    // 'svg'  => ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain'],
    'svg'  => ['image/svg+xml', 'image/svg'],

    // 📄 Tài liệu
    'pdf'  => ['application/pdf'],
    'doc'  => ['application/msword'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    'ppt'  => ['application/vnd.ms-powerpoint'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
    'pps'  => ['application/vnd.ms-powerpoint'],
    'ppsx' => ['application/vnd.openxmlformats-officedocument.presentationml.slideshow'],
    'xls'  => ['application/vnd.ms-excel'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    'odt'  => ['application/vnd.oasis.opendocument.text'],
    'key'  => ['application/x-iwork-keynote-skey', 'application/vnd.apple.keynote'],

    // 🎵 Âm thanh
    'mp3'  => ['audio/mpeg', 'audio/mp3'],
    'm4a'  => ['audio/mp4', 'audio/x-m4a'],
    'ogg'  => ['audio/ogg', 'application/ogg'],
    'oga'  => ['audio/ogg'],
    'wav'  => ['audio/wav', 'audio/x-wav'],
    'wma'  => ['audio/x-ms-wma'],

    // 🎬 Video
    'mp4'  => ['video/mp4'],
    'm4v'  => ['video/x-m4v'],
    'mov'  => ['video/quicktime'],
    'wmv'  => ['video/x-ms-wmv'],
    'avi'  => ['video/x-msvideo'],
    'mpg'  => ['video/mpeg'],
    'ogv'  => ['video/ogg'],
    '3gp'  => ['video/3gpp'],
    '3g2'  => ['video/3gpp2']
]);