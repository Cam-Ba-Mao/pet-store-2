<?php
if (!defined('BM_MEDIA_ACCESS')) {
    http_response_code(403);
    exit('403 Forbidden - Direct access not allowed');
}

/**
 * Đọc cookie bm_rfm_access_token. Trả về null nếu không có, sai chữ ký hoặc hết hạn.
 */
function read_fm_cookie(): ?array
{
    $cookie = $_COOKIE['bm_rfm_access_token'] ?? '';
    if (!is_string($cookie) || strpos($cookie, '.') === false) {
        return null;
    }

    // Phân tách cookie thành payload + chữ ký, kiểm tra chữ ký (tránh cookie bị giả mạo)
    list($encodedPayload, $signature) = explode('.', $cookie, 2);
    $payload = (string) base64_decode($encodedPayload, true);
    if (!hash_equals(hash_hmac('sha256', $payload, SECRET_KEY), $signature)) {
        return null;
    }

    $userData = json_decode($payload, true);
    if (!is_array($userData) || empty($userData['exp']) || time() > $userData['exp']) {
        return null;
    }

    // Phân quyền hoặc tài khoản vừa thay đổi (BmAuth::expireCookieRFM): phải nhận cookie mới từ trang quản trị
    return ($userData['iat'] ?? 0) < (int) @filemtime(MEDIA_DATA_DIR . '/permissions.stamp') ? null : $userData;
}

/**
 * Người đang đăng nhập, để ghi ai tải lên / ai xóa. Đọc từ cookie thật kể cả khi bật DEBUG.
 */
function current_fm_user(): ?array
{
    $user = read_fm_cookie();
    return $user ? ['id' => $user['user_id'], 'name' => $user['display_name'] ?? $user['user_name']] : null;
}

/**
 * Người đang dùng FileManager, null nếu chưa đăng nhập. Bật DEBUG thì luôn là quản trị viên.
 */
function fm_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = DEBUG === true ? ['user_id' => 1, 'user_name' => 'dev_local', 'user_role' => 'administrator'] : read_fm_cookie();
    }
    return $user;
}

/** Vai trò này chỉ được đụng tới file của chính mình? */
function fm_own_files_only(): bool
{
    return in_array(fm_user()['user_role'] ?? '', OWN_FILES_ROLES, true);
}

/**
 * Có quyền không: index (xem) | create (thêm) | edit (sửa) | delete (xóa) | purge (xóa hẳn khỏi thùng rác).
 * Truyền $fullPath để kiểm tra thêm quyền trên đúng file, thư mục đó.
 */
function fm_can(string $action, ?string $fullPath = null): bool
{
    $user = fm_user();
    if (!$user) return false;
    if (($user['user_role'] ?? '') === 'administrator') return true;

    return in_array($action, $user['media'] ?? [], true)
        && ($fullPath === null || !fm_own_files_only() || media_is_owner($fullPath, $user['user_id']));
}

/**
 * Chặn người chưa đăng nhập hoặc không có quyền xem Media.
 */
function validate_fm_cookie(): void
{
    if (!fm_can('index')) redirect_home();
}

/**
 * Hàm xử lý khi không có quyền hoặc Cookie không hợp lệ
 */
function redirect_home(): void
{
    // Nếu gọi qua AJAX/API -> Trả về lỗi 401 JSON
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' || isset($_REQUEST['action'])) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Phiên làm việc đã hết hạn hoặc quyền vừa thay đổi, hãy tải lại trang quản trị.']);
        exit;
    }

    // Nếu truy cập trực tiếp file (như dialog.php) -> Hiển thị trang Access Denied
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    die('
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <title>403 Forbidden</title>
            <style>
                body { font-family: sans-serif; background: #f8f9fa; display: flex; height: 100vh; align-items: center; justify-content: center; margin: 0; }
                .box { text-align: center; padding: 30px; background: #fff; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
                h1 { color: #dc3545; margin-bottom: 10px; font-size: 24px; }
                p { color: #6c757d; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class="box">
                <h1>403 - Truy cập bị từ chối</h1>
                <p>Bạn không có quyền truy cập hoặc phiên làm việc đã hết hạn.</p>
            </div>
        </body>
        </html>
    ');
}