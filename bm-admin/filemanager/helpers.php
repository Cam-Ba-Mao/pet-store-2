<?php
if (!defined('BM_MEDIA_ACCESS')) {
    http_response_code(403);
    exit('403 Forbidden - Direct access not allowed');
}

// Thẻ SVG được giữ. Không có script, foreignObject, iframe... và thẻ của không gian tên khác
const SVG_ELEMENTS = [
    'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'style', 'switch', 'view', 'a', 'image',
    'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'textPath',
    'linearGradient', 'radialGradient', 'stop', 'pattern', 'clipPath', 'mask', 'marker', 'filter',
    'feBlend', 'feColorMatrix', 'feComponentTransfer', 'feComposite', 'feConvolveMatrix', 'feDiffuseLighting',
    'feDisplacementMap', 'feDistantLight', 'feDropShadow', 'feFlood', 'feFuncA', 'feFuncB', 'feFuncG', 'feFuncR',
    'feGaussianBlur', 'feImage', 'feMerge', 'feMergeNode', 'feMorphology', 'feOffset', 'fePointLight',
    'feSpecularLighting', 'feSpotLight', 'feTile', 'feTurbulence',
    'animate', 'animateTransform', 'animateMotion', 'mpath', 'set',
];
const SVG_NS = 'http://www.w3.org/2000/svg';
const XLINK_NS = 'http://www.w3.org/1999/xlink';

/**
 * Làm sạch nội dung tệp SVG để chống tấn công XSS. Trả về false nếu tệp không phải SVG hợp lệ
 */
function sanitize_svg_content($filePath) {
    $content = @file_get_contents($filePath);
    $clean = $content === false ? null : sanitize_svg_string($content);

    return $clean !== null && file_put_contents($filePath, $clean) !== false;
}

function sanitize_svg_string($content) {
    $doc = new DOMDocument();
    $errors = libxml_use_internal_errors(true);
    // File của Illustrator khai báo ENTITY nên phải thay thế, nhưng không được đọc file hay địa chỉ bên ngoài
    libxml_set_external_entity_loader(static function () { return null; });
    $loaded = $content !== '' && $doc->loadXML($content, LIBXML_NONET | LIBXML_NOENT);
    libxml_set_external_entity_loader(null);
    libxml_clear_errors();
    libxml_use_internal_errors($errors);

    $root = $loaded ? $doc->documentElement : null;
    if (!$root || $root->localName !== 'svg') return null;

    // SVG viết thiếu xmlns: trình duyệt cũng không hiển thị được, nên thêm vào rồi đọc lại
    if ($root->namespaceURI === null) {
        $root->setAttribute('xmlns', SVG_NS);
        return sanitize_svg_string($doc->saveXML($root));
    }
    if ($root->namespaceURI !== SVG_NS) return null;

    sanitize_svg_element($root);

    // Chỉ xuất thẻ gốc: bỏ DOCTYPE, xml-stylesheet và chú thích nằm ngoài
    $doc->encoding = 'UTF-8';
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $doc->saveXML($root) . "\n";
}

function sanitize_svg_element(DOMElement $element) {
    foreach (iterator_to_array($element->attributes) as $attribute) {
        $name = strtolower($attribute->localName);
        $value = $attribute->value;

        if (strpos($name, 'on') === 0) {
            $keep = false;
        } elseif ($name === 'href') {
            $keep = in_array($attribute->namespaceURI, [null, '', XLINK_NS], true) && is_safe_svg_link($element->localName, $value);
        } else {
            $keep = in_array($attribute->namespaceURI, [null, '', XLINK_NS, 'http://www.w3.org/XML/1998/namespace'], true)
                && $name !== 'base' && is_safe_svg_css($value);
        }

        if (!$keep) $element->removeAttributeNode($attribute);
    }

    foreach (iterator_to_array($element->childNodes) as $child) {
        if ($child instanceof DOMElement) {
            $allowed = $child->namespaceURI === SVG_NS && in_array($child->localName, SVG_ELEMENTS, true);

            // Hiệu ứng đổi href hoặc on... có thể đưa mã độc vào sau khi đã lọc
            $target = strtolower(preg_replace('/^.*:|\s+/', '', $child->getAttribute('attributeName')));
            if ($target === 'href' || strpos($target, 'on') === 0) $allowed = false;
            if ($child->localName === 'style' && !is_safe_svg_css($child->textContent)) $allowed = false;

            if ($allowed) {
                sanitize_svg_element($child);
            } else {
                $element->removeChild($child);
            }
        } elseif (!$child instanceof DOMText) { // DOMText gồm cả CDATA
            $element->removeChild($child);
        }
    }
}

function is_safe_svg_link($tag, $url) {
    $url = preg_replace('/[\x00-\x20\x7F]+/', '', $url);
    if ($url === '' || $url[0] === '#') return true;
    if ($tag === 'a') return (bool) preg_match('#^https?://#i', $url);

    return in_array($tag, ['image', 'feImage'], true)
        && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[a-z0-9+/=]+$#i', $url);
}

// Giá trị thuộc tính và CSS: chỉ cho url(#id), không tải gì từ bên ngoài
function is_safe_svg_css($css) {
    if (preg_match('/@import|expression\s*\(|javascript\s*:|-moz-binding|behaviou?r\s*:/i', $css)) return false;
    if (strpos($css, '\\') !== false) return false;

    return !preg_match('/url\s*\(\s*["\']?\s*(?!["\'\s#]|data:(image\/(png|jpe?g|gif|webp)|(application|font)\/[\w.+-]+);base64,)/i', $css);
}

// Bảo mật đường dẫn truyền vào tránh LFI / Path Traversal
function sanitize_path($path) {
    if ($path === 'root' || empty($path)) {
        return '';
    }
    $path = preg_replace('/^root(\/|$)/', '', $path);

    // Xóa tất cả các đoạn có chứa .. bằng vòng lặp hoặc regex chuẩn
    do {
        $path = str_replace(['../', '..\\', '..'], '', $path, $count);
    } while ($count > 0);

    return trim($path, '/\\');
}

// Tên file / thư mục người dùng đặt: không có ký tự đặc biệt của ổ đĩa và HTML, không bắt đầu bằng dấu chấm
function is_valid_name($name) {
    return (bool) preg_match('/^[^.\/\\\\<>:"|?*\x00-\x1f][^\/\\\\<>:"|?*\x00-\x1f]*(?<![. ])$/', $name);
}

// Địa chỉ của file trong uploads/. Mã hóa các ký tự làm trình duyệt hiểu sai địa chỉ
function file_url($relPath) {
    return BASE_URL . '/' . strtr(ltrim($relPath, '/'), ['%' => '%25', '#' => '%23', '?' => '%3F']);
}

// Lấy đường dẫn vật lý tuyệt đối an toàn trên ổ đĩa. Trả về null nếu không tồn tại hoặc nằm ngoài UPLOAD_DIR
function get_real_path($path, $create = false) {
    $cleanPath = sanitize_path($path);
    $targetPath = UPLOAD_DIR . ($cleanPath ? '/' . $cleanPath : '');

    if ($create && !file_exists($targetPath)) {
        @mkdir($targetPath, DIR_PERMISSION, true);
    }

    $realTarget = realpath($targetPath);
    $realUploadDir = realpath(UPLOAD_DIR);

    return $realTarget !== false && is_inside($realTarget, $realUploadDir) ? $realTarget : null;
}

// $path có phải chính là thư mục $dir hoặc nằm trong đó không (cả hai đã qua realpath)
function is_inside($path, $dir) {
    return $path === $dir || strpos($path, rtrim($dir, '/\\') . DIRECTORY_SEPARATOR) === 0;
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
    if (!defined('DEBUG') || DEBUG !== true) return ['valid' => true];

    $docRoot   = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $uploadDir = realpath(UPLOAD_DIR);
    if (!$docRoot || !$uploadDir) return ['valid' => true];

    $docRoot   = rtrim(str_replace('\\', '/', $docRoot), '/');
    $uploadDir = str_replace('\\', '/', $uploadDir);

    // uploads nằm ngoài gốc web (Alias, symlink...) -> không suy ra được URL nên bỏ qua
    if (stripos($uploadDir . '/', $docRoot . '/') !== 0) return ['valid' => true];

    // URL đúng = domain + vị trí thật của UPLOAD_DIR tính từ gốc web
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $expected = $protocol . $host . substr($uploadDir, strlen($docRoot));

    if (rtrim(BASE_URL, '/') !== $expected) {
        return [
            'valid' => false,
            'message' => "Lỗi cấu hình BASE_URL: Đang đặt là \"" . BASE_URL . "\" nhưng thực tế phải là \"" . $expected . "\"."
        ];
    }

    return ['valid' => true];
}

// Lấy danh sách File và Folder
function scan_directory($subpath = '') {
    $cleanPath = sanitize_path($subpath);
    $targetDir = get_real_path($cleanPath);
    
    if (!$targetDir || !is_dir($targetDir)) return [];

    $items = [];
    $files = array_diff(scandir($targetDir), ['.', '..']);

    foreach ($files as $file) {
        // Loại bỏ file .htaccess và các file rác hệ thống của macOS và Windows
        if ($file === '.htaccess' || $file === '.DS_Store' || $file === 'Thumbs.db') continue;

        $fullPath = $targetDir . '/' . $file;
        $isDir = is_dir($fullPath);
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $bytes = $isDir ? 0 : (int) filesize($fullPath);
        $time = (int) filemtime($fullPath);

        // Phân loại kiểu file hiển thị UI
        $fileType = 'file';
        if ($isDir) {
            $fileType = 'folder';
        } elseif (in_array($ext, FILE_TYPES['image'], true)) {
            $fileType = 'image';
        } elseif ($ext === 'pdf') {
            $fileType = 'pdf';
        } elseif (in_array($ext, ['mp4', 'webm', 'mkv', 'avi'])) {
            $fileType = 'video';
        } elseif (in_array($ext, ['mp3', 'wav', 'ogg'])) {
            $fileType = 'audio';
        }


        $items[] = [
            'type'     => $isDir ? 'folder' : 'file',
            'fileType' => $fileType,
            'name'     => $file,
            'ext'      => $ext,
            'bytes'    => $bytes,
            'time'     => $time,
            'size'     => $isDir ? '-' : format_bytes($bytes),
            'dim'      => '-', // Được điền sau khi phân trang (add_image_details)
            'date'     => date('y-m-d', $time),
            'url'      => $isDir ? '' : file_url(($cleanPath ? $cleanPath . '/' : '') . $file),
            'ver'      => $isDir ? '' : thumb_version($fullPath) // Dùng để hiển thị đúng bản mới nhất
        ];
    }
    return $items;
}

// Lọc theo loại file (luôn giữ thư mục để còn bấm vào duyệt) và theo tên
function filter_items($items, $types, $keyword) {
    $types = array_filter($types, fn ($type) => isset(FILE_TYPES[$type]));
    return array_values(array_filter($items, function ($item) use ($types, $keyword) {
        if ($keyword !== '' && mb_stripos($item['name'], $keyword) === false) return false;
        if ($item['type'] === 'folder') return true;
        foreach ($types as $type) {
            if (!in_array($item['ext'], FILE_TYPES[$type], true)) return false;
        }
        return true;
    }));
}

// Sắp xếp cả thư mục, thư mục con luôn đứng trước file. Giống nhau thì xếp theo tên
function sort_items(&$items, $field, $descending) {
    $keys = ['date' => 'time', 'size' => 'bytes', 'fileType' => 'ext'];
    $key = $keys[$field] ?? null;
    usort($items, function ($a, $b) use ($key, $descending) {
        if ($a['type'] !== $b['type']) return $a['type'] === 'folder' ? -1 : 1;
        $byName = strnatcasecmp($a['name'], $b['name']);
        $result = $key ? $a[$key] <=> $b[$key] : $byName;
        return ($descending ? -$result : $result) ?: $byName;
    });
}

/**
 * Bổ sung kích thước và URL thumbnail cho các ảnh của TRANG HIỆN TẠI.
 * Gọi sau khi phân trang để không phải mở toàn bộ ảnh trong thư mục.
 */
function add_image_details($items, $subpath = '') {
    $cleanPath = sanitize_path($subpath);
    $dir = get_real_path($cleanPath);

    foreach ($items as &$item) {
        if ($item['fileType'] !== 'image' || $item['ext'] === 'svg') continue;

        $fullPath = $dir . DIRECTORY_SEPARATOR . $item['name'];
        $info = @getimagesize($fullPath);
        if (!$info) continue;

        $item['dim'] = $info[0] . 'x' . $info[1];

        $relPath = ($cleanPath ? $cleanPath . '/' : '') . $item['name'];
        if (needs_thumbnail($fullPath, $info) && get_real_path($relPath) === realpath($fullPath)) {
            $item['thumb'] = 'thumb.php?' . http_build_query([
                'f' => $relPath,
                'v' => thumb_version($fullPath)
            ]);
        }
    }
    unset($item);

    return $items;
}

// Ảnh có cần (và có thể) tạo thumbnail không? Nếu không, giao diện dùng ảnh gốc
function needs_thumbnail($fullPath, $info) {
    // GIF giữ ảnh gốc để không mất ảnh động
    $loaders = [
        IMAGETYPE_JPEG => 'imagecreatefromjpeg',
        IMAGETYPE_PNG  => 'imagecreatefrompng',
        IMAGETYPE_WEBP => 'imagecreatefromwebp'
    ];
    if (!function_exists('imagewebp') || !isset($loaders[$info[2]]) || !function_exists($loaders[$info[2]])) {
        return false;
    }

    // Ảnh vốn đã nhỏ
    if (max($info[0], $info[1]) <= THUMB_SIZE && filesize($fullPath) <= 30 * 1024) {
        return false;
    }

    // Ảnh quá lớn so với bộ nhớ PHP (GD cần khoảng 5 byte mỗi pixel, x2 khi xoay theo EXIF)
    $limit = ini_parse_quantity(ini_get('memory_limit'));
    return $limit <= 0 || $info[0] * $info[1] * 10 < $limit - memory_get_usage() - 16 * 1024 * 1024;
}

// Đổi mỗi khi file gốc thay đổi -> URL thumbnail đổi theo, trình duyệt không dùng ảnh cũ
function thumb_version($fullPath) {
    return filemtime($fullPath) . '-' . filesize($fullPath);
}

// Tiền tố file cache của một ảnh: <THUMB_DIR>/ab/<sha1>
function thumb_prefix($fullPath) {
    $rel = str_replace('\\', '/', $fullPath);
    $root = str_replace('\\', '/', realpath(UPLOAD_DIR)) . '/';
    if (strpos($rel, $root) === 0) $rel = substr($rel, strlen($root)); // Ảnh trong thùng rác thì dùng cả đường dẫn
    $hash = sha1($rel);
    return THUMB_DIR . '/' . substr($hash, 0, 2) . '/' . $hash;
}

/**
 * Trả về đường dẫn thumbnail WebP (tạo mới nếu chưa có), false nếu không tạo được
 */
function get_thumbnail($fullPath) {
    $prefix = thumb_prefix($fullPath);
    $dest = $prefix . '-' . thumb_version($fullPath) . '-' . THUMB_SIZE . '.webp';
    if (is_file($dest)) return $dest;

    $info = @getimagesize($fullPath);
    if (!$info || !needs_thumbnail($fullPath, $info)) return false;

    $src = @imagecreatefromstring(file_get_contents($fullPath));
    if (!$src) return false;

    [$w, $h] = $info;
    $scale = min(1, THUMB_SIZE / max($w, $h));
    $tw = max(1, (int)round($w * $scale));
    $th = max(1, (int)round($h * $scale));

    $thumb = imagecreatetruecolor($tw, $th);
    imagealphablending($thumb, false);
    imagesavealpha($thumb, true);
    imagecopyresampled($thumb, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
    unset($src);

    // Trình duyệt tự xoay ảnh gốc theo EXIF, thumbnail phải xoay sẵn
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($fullPath);
        $orientation = (int)($exif['Orientation'] ?? 1);
        if (in_array($orientation, [2, 5, 7], true)) imageflip($thumb, IMG_FLIP_HORIZONTAL);
        if ($orientation === 4) imageflip($thumb, IMG_FLIP_VERTICAL);
        $angle = [3 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90][$orientation] ?? 0;
        if ($angle) $thumb = imagerotate($thumb, $angle, 0);
    }

    if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), DIR_PERMISSION, true) && !is_dir(dirname($dest))) {
        return false;
    }

    // Ghi ra file tạm rồi đổi tên để request khác không đọc phải file dở dang
    $tmp = $dest . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (!@imagewebp($thumb, $tmp, 75)) {
        @unlink($tmp);
        return false;
    }
    foreach (glob($prefix . '-*.webp') ?: [] as $old) {
        if ($old !== $dest) @unlink($old);
    }
    if (!@rename($tmp, $dest)) @unlink($tmp);

    return is_file($dest) ? $dest : false;
}

// Xóa thumbnail của một ảnh, hoặc của mọi ảnh trong thư mục (khi xóa / đổi tên / di chuyển)
function purge_thumbnails($target) {
    if (is_dir($target)) {
        foreach (array_diff(scandir($target), ['.', '..']) as $file) {
            purge_thumbnails($target . '/' . $file);
        }
    } elseif (is_file($target)) {
        foreach (glob(thumb_prefix(realpath($target)) . '-*.webp') ?: [] as $thumb) {
            @unlink($thumb);
        }
    }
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
        $copied = is_dir($dst);
        foreach ($files as $file) {
            $copied = copy_recursive("$src/$file", "$dst/$file") && $copied;
        }
        return $copied;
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