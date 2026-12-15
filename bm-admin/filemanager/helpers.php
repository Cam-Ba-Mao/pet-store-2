<?php
if (!defined('BM_MEDIA_ACCESS')) {
    http_response_code(403);
    exit('403 Forbidden - Direct access not allowed');
}

/**
 * Làm sạch nội dung tệp SVG để chống tấn công XSS
 */
function sanitize_svg_content($filePath) {
    $content = file_get_contents($filePath);
    if ($content === false) return false;

    // Loại bỏ thẻ <script>...</script>
    $content = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $content);
    
    // Loại bỏ các sự kiện inline Javascript (onload=, onclick=, onerror=...)
    $content = preg_replace('/on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $content);
    
    // Loại bỏ javascript: pseudo-protocol trong href hoặc xlink:href
    $content = preg_replace('/href\s*=\s*("|\')\s*javascript:[^"\']*("|\')/i', '', $content);

    file_put_contents($filePath, $content);
    return true;
}

// Bảo mật đường dẫn truyền vào tránh LFI / Path Traversal
function sanitize_path($path) {
    if ($path === 'root' || empty($path)) {
        return '';
    }
    $path = preg_replace('/^root\/?/', '', $path);

    // Xóa tất cả các đoạn có chứa .. bằng vòng lặp hoặc regex chuẩn
    do {
        $path = str_replace(['../', '..\\', '..'], '', $path, $count);
    } while ($count > 0);

    return trim($path, '/\\');
}

// Lấy đường dẫn vật lý tuyệt đối an toàn trên ổ đĩa
function get_real_path($path, $create = false) {
    $cleanPath = sanitize_path($path);
    $targetPath = UPLOAD_DIR . ($cleanPath ? '/' . $cleanPath : '');

    if ($create && !file_exists($targetPath)) {
        mkdir($targetPath, DIR_PERMISSION, true);
    }

    $realTarget = realpath($targetPath);
    $realUploadDir = realpath(UPLOAD_DIR);

    // Nếu đường dẫn hợp lệ, kiểm tra xem nó có nằm bên trong UPLOAD_DIR không
    if ($realTarget !== false && strpos($realTarget, $realUploadDir) === 0) {
        return $realTarget;
    }

    // Nếu vượt ranh giới UPLOAD_DIR -> Trả về UPLOAD_DIR gốc
    return $realUploadDir;
}

// Chặn upload các đuôi file nguy hiểm (Thực thi mã độc RCE)
function is_allowed_extension($fileName) {
    $fileName = basename($fileName);
    
    // Chặn tuyệt đối các file ẩn/cấu hình nguy hiểm
    if (strpos($fileName, '.') === 0 || strtolower($fileName) === '.htaccess') {
        return false;
    }

    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    if (empty($ext)) {
        return false; // Thay đổi từ true -> false để tránh lách luật file không đuôi
    }
    
    return in_array($ext, ALLOWED_EXTENSIONS, true);
}

/**
 * Kiểm tra Mime-Type thực tế của file tạm (dành cho $_FILES)
 * Tương thích PHP 8.2 đến 8.5+
 */
function is_allowed_mime_type($tmpPath, $extension) {
    if (!file_exists($tmpPath)) return false;

    $ext = strtolower($extension);
    if (!isset(ALLOWED_MIME_TYPES[$ext])) return false;

    // 🔍 Kiểm tra tính hợp lệ cú pháp XML riêng cho SVG
    if ($ext === 'svg') {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_file($tmpPath);
        if ($xml === false) {
            libxml_clear_errors();
            return false; // Chặn ngay nếu file SVG hỏng cú pháp XML
        }
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) return false;
    
    $detectedMime = finfo_file($finfo, $tmpPath);
    
    // PHP 8.5+ tự động giải phóng finfo, các bản cũ (8.2, 8.3, 8.4) cần gọi finfo_close
    if (is_resource($finfo) || is_object($finfo)) {
        if (function_exists('finfo_close')) {
            @finfo_close($finfo);
        }
    }

    return in_array($detectedMime, ALLOWED_MIME_TYPES[$ext], true);
}

/**
 * Kiểm tra Mime-Type thực tế từ chuỗi Binary Stream (dành cho cURL download)
 * Tương thích PHP 8.2 đến 8.5+
 */
function is_allowed_mime_type_stream($binaryContent, $extension) {
    $ext = strtolower($extension);
    if (!isset(ALLOWED_MIME_TYPES[$ext])) return false;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) return false;
    
    $detectedMime = finfo_buffer($finfo, $binaryContent);
    
    if (is_resource($finfo) || is_object($finfo)) {
        if (function_exists('finfo_close')) {
            @finfo_close($finfo);
        }
    }

    return in_array($detectedMime, ALLOWED_MIME_TYPES[$ext], true);
}

// Định dạng dung lượng hiển thị (KB, MB, GB)
function format_bytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

/**
 * Kiểm tra xem BASE_URL có khớp với thực tế hay không
 */
function check_base_url_validity() {
    // Chỉ kiểm tra khi đang bật chế độ DEBUG
    if (!defined('DEBUG') || DEBUG !== true) return true;

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Lấy thư mục gốc hiện tại mà script đang chạy (Ví dụ: /Note-Code/Media)
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    
    // Kiểm tra xem BASE_URL có chứa đúng host và path tương đối hay không
    // Ví dụ: BASE_URL đúng phải bắt đầu bằng http://localhost/Note-Code/Media/...
    $expectedBasePath = $protocol . $host . $scriptDir;
    
    if (strpos(BASE_URL, $expectedBasePath) === false) {
        return [
            'valid' => false,
            'message' => "Lỗi cấu hình BASE_URL: Đang đặt là \"" . BASE_URL . "\" nhưng thực tế phải bắt đầu bằng \"" . $expectedBasePath . "/uploads\"."
        ];
    }
    
    return ['valid' => true];
}

// Lấy danh sách File và Folder
function scan_directory($subpath = '') {
    $cleanPath = sanitize_path($subpath);
    $targetDir = get_real_path($cleanPath);
    
    if (!is_dir($targetDir)) return [];

    $items = [];
    $files = array_diff(scandir($targetDir), ['.', '..']);

    foreach ($files as $file) {
        // Loại bỏ file .htaccess và các file rác hệ thống của macOS và Windows
        if ($file === '.htaccess' || $file === '.DS_Store' || $file === 'Thumbs.db') continue;

        $fullPath = $targetDir . '/' . $file;
        $isDir = is_dir($fullPath);
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        // Phân loại kiểu file hiển thị UI
        $fileType = 'file';
        if ($isDir) {
            $fileType = 'folder';
        } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'])) {
            $fileType = 'image';
        } elseif ($ext === 'pdf') {
            $fileType = 'pdf';
        } elseif (in_array($ext, ['mp4', 'webm', 'mkv', 'avi'])) {
            $fileType = 'video';
        } elseif (in_array($ext, ['mp3', 'wav', 'ogg'])) {
            $fileType = 'audio';
        }

        // Tính kích thước hình ảnh (width x height)
        $dim = '-';
        if ($fileType === 'image' && $ext !== 'svg' && file_exists($fullPath)) {
            $imgInfo = @getimagesize($fullPath);
            if ($imgInfo && isset($imgInfo[0], $imgInfo[1])) {
                $dim = $imgInfo[0] . 'x' . $imgInfo[1];
            }
        }

        // Tạo URL tuyệt đối không bị dính chữ /root/
        $relUrlPath = ($cleanPath ? $cleanPath . '/' : '') . $file;
        $fileUrl = $isDir ? '' : BASE_URL . '/' . ltrim($relUrlPath, '/');

        $items[] = [
            'type'     => $isDir ? 'folder' : 'file',
            'fileType' => $fileType,
            'name'     => $file,
            'ext'      => $ext,
            'size'     => $isDir ? '-' : format_bytes(filesize($fullPath)),
            'dim'      => $dim, 
            'date'     => date('y-m-d', filemtime($fullPath)),
            'url'      => $fileUrl
        ];
    }
    return $items;
}

// Xóa đệ quy File / Thư mục
function delete_recursive($target) {
    if (is_dir($target)) {
        $files = array_diff(scandir($target), ['.', '..']);
        foreach ($files as $file) {
            delete_recursive($target . '/' . $file);
        }
        return rmdir($target);
    } elseif (file_exists($target)) {
        return unlink($target);
    }
    return false;
}

// Sao chép thư mục đệ quy
function copy_recursive($src, $dst) {
    if (is_dir($src)) {
        @mkdir($dst, DIR_PERMISSION, true);
        $files = array_diff(scandir($src), ['.', '..']);
        foreach ($files as $file) {
            copy_recursive("$src/$file", "$dst/$file");
        }
        return true;
    } elseif (file_exists($src)) {
        $copied = copy($src, $dst);
        if ($copied) {
            @chmod($dst, FILE_PERMISSION);
        }
        return $copied;
    }
    return false;
}

/**
 * debug function
 */
if (!function_exists('dd')) {
    function dd($a, $b = false, $c = true) {
        $display = $b ? 'style="display:none"' : '';
        echo '<div class="dd-debug" ' . $display . '>';
        if (is_array($a) || is_object($a)) {
            echo '<pre>';
            print_r($a);
            echo '</pre>';
        } else {
            var_dump($a);
        }
        echo '</div>';
        if ($c) {
            die();
        }
    }
}

/**
 * Kiểm tra IP công cộng hợp lệ (Chống SSRF IPv4 & IPv6)
 */
function is_public_ip($ip) {
    return filter_var(
        $ip, 
        FILTER_VALIDATE_IP, 
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    ) !== false;
}

/**
 * Tạo CSRF Token
 */
function generate_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Xác thực CSRF Token
 */
function validate_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function asset_v($path) {
    $file = __DIR__ . '/' . ltrim($path, '/');
    if (file_exists($file)) {
        return $path . '?v=' . filemtime($file);
    }
    return $path;
}

/**
 * Tạo đường dẫn/tên file không trùng lặp nếu file đã tồn tại trên đĩa
 */
function get_unique_filename($targetDir, $originalName) {
    $info = pathinfo($originalName);
    $filename = $info['filename'];
    $extension = isset($info['extension']) && $info['extension'] !== '' ? '.' . $info['extension'] : '';

    $destPath = $targetDir . '/' . $originalName;
    $counter = 1;

    while (file_exists($destPath)) {
        $destPath = $targetDir . '/' . $filename . '_' . $counter . $extension;
        $counter++;
    }

    return basename($destPath);
}