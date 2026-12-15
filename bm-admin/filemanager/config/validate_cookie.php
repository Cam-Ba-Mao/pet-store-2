<?php
if (!defined('BM_MEDIA_ACCESS')) {
    http_response_code(403);
    exit('403 Forbidden - Direct access not allowed');
}

/**
 * Kiểm tra và xác thực cookie bm_rfm_access_token.
 * Nếu hợp lệ → trả về mảng userData.
 * Nếu không hợp lệ → tự động redirect về trang chủ.
 */
function validate_fm_cookie(): array
{
    // Nếu đang dev thì bypass luôn, trả về user mock
    if (defined('DEBUG') && DEBUG === true) {
        return [
            'user_id'   => 1,
            'user_name' => 'dev_local',
            'user_role' => 'administrator'
        ];
    }
    
    $cookieName = 'bm_rfm_access_token';
    $allowedRoles = ['administrator', 'editor', 'author']; // danh sách quyền được phép truy cập

    // 1️⃣ Kiểm tra sự tồn tại của cookie
    if (empty($_COOKIE[$cookieName]) || strpos($_COOKIE[$cookieName], '.') === false) {
        redirect_home();
    }

    // 2️⃣ Phân tách cookie thành payload + chữ ký
    list($encodedPayload, $signature) = explode('.', $_COOKIE[$cookieName], 2);
    $payload = base64_decode($encodedPayload, true);

    // 3️⃣ Kiểm tra chữ ký (tránh cookie bị giả mạo)
    $expectedSig = hash_hmac('sha256', $payload, SECRET_KEY);
    if (!hash_equals($expectedSig, $signature)) {
        // Cookie bị sửa
        redirect_home();
    }

    // 4️⃣ Giải mã payload JSON
    $userData = json_decode($payload, true);
    if (!is_array($userData)) {
        redirect_home();
    }

    // Kiểm tra xem cookie đã hết hạn chưa
    if (empty($userData['exp']) || time() > $userData['exp']) {
        redirect_home();
    }

    // 5️⃣ Kiểm tra quyền người dùng
    if (empty($userData['user_role']) || !in_array($userData['user_role'], $allowedRoles, true)) {
        redirect_home();
    }

    // ✅ Hợp lệ → trả về dữ liệu user
    return $userData;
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
        echo json_encode(['status' => 'error', 'message' => 'Phiên làm việc hết hạn hoặc không đủ quyền!']);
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