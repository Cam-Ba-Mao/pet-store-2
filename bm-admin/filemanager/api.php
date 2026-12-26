<?php
define('BM_MEDIA_ACCESS', true);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/media_index.php';
require_once __DIR__ . '/config/validate_cookie.php';

// Xác thực cookie token đối với tất cả các API request
$currentUser = validate_fm_cookie();

// Xác thực CSRF Token cho toàn bộ Request
$headers = getallheaders();
$csrfToken = $_REQUEST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($headers['X-CSRF-TOKEN'] ?? '');

if (!validate_csrf_token($csrfToken)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi bảo mật: CSRF Token không hợp lệ.']);
    exit;
}

$action = $_REQUEST['action'] ?? '';
$path = $_REQUEST['fldr'] ?? '';

switch ($action) {
    // 1. Lấy danh sách File / Folder (Có hỗ trợ phân trang)
    case 'list':
        $page  = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 60;
        $type  = $_GET['type'] ?? ''; // Lấy tham số type từ query string

        // 🔍 Kiểm tra tính hợp lệ của BASE_URL trước khi render
        $baseUrlCheck = check_base_url_validity();

        // Lấy tất cả items từ thư mục
        $allItems = scan_directory($path);

        // ĐỊNH NGHĨA DANH SÁCH ĐUÔI FILE THEO TYPE
        $typeExtensions = [
            'image'   => ['jpg', 'jpeg', 'png', 'gif', 'ico', 'webp', 'avif', 'svg'],
            'text'    => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'pps', 'ppsx', 'xls', 'xlsx', 'odt', 'key', 'txt'],
            'video'   => ['mp4', 'm4v', 'mov', 'wmv', 'avi', 'mpg', 'ogv', '3gp', '3g2'],
            'audio'   => ['mp3', 'm4a', 'ogg', 'oga', 'wav', 'wma'],
            'archive' => ['zip', 'rar', '7z', 'tar', 'gz']
        ];

        // NẾU CÓ TRUYỀN PARAM TYPE HỢP LỆ -> LỌC FILE NHƯNG VẪN GIỮ LẠI THƯ MỤC (FOLDER)
        if (!empty($type) && isset($typeExtensions[$type])) {
            $allowedExts = $typeExtensions[$type];
            $allItems = array_values(array_filter($allItems, function($item) use ($allowedExts) {
                // Luôn giữ lại thư mục để người dùng bấm vào duyệt
                if ($item['type'] === 'folder') {
                    return true;
                }
                // Nếu là file thì kiểm tra xem đuôi mở rộng có nằm trong danh sách cho phép không
                $ext = strtolower(pathinfo($item['name'], PATHINFO_EXTENSION));
                return in_array($ext, $allowedExts, true);
            }));
        }

        $totalItems = count($allItems);
        $totalPages = ceil($totalItems / $limit);

        usort($allItems, function($a, $b) {
            if ($a['type'] === 'folder' && $b['type'] !== 'folder') return -1;
            if ($a['type'] !== 'folder' && $b['type'] === 'folder') return 1;
            return strnatcasecmp($a['name'], $b['name']);
        });

        // Cắt mảng lấy danh sách items theo trang
        $offset = ($page - 1) * $limit;
        $pagedItems = add_image_details(array_slice($allItems, $offset, $limit), $path);

        // Người tải lên, hiện trong hộp thoại xóa
        $uploads = media_index()['uploads'];
        $prefix = sanitize_path($path) === '' ? '' : sanitize_path($path) . '/';
        foreach ($pagedItems as &$item) {
            if ($uploader = $uploads[$prefix . $item['name']] ?? null) {
                $item['uploader'] = $uploader['name'] . ' · ' . date('d/m/Y H:i', $uploader['time']);
            }
        }
        unset($item);

        echo json_encode([
            'status'     => 'success', 
            'base_warning' => $baseUrlCheck['valid'] ? null : $baseUrlCheck['message'], // 👈 Gửi cảnh báo về giao diện
            'data'       => $pagedItems,
            'trash'      => trash_count(),
            'pagination' => [
                'page'          => $page,
                'limit'         => $limit,
                'total_items'   => $totalItems,
                'total_folders' => count(array_filter($allItems, fn($i) => $i['type'] === 'folder')),
                'total_files'   => count(array_filter($allItems, fn($i) => $i['type'] !== 'folder')),
                'total_pages'   => $totalPages,
                'has_more'      => $page < $totalPages
            ]
        ]);
        break;

    // 2. Tạo Thư mục mới
    case 'create_folder':
        $folderName = sanitize_path($_POST['name'] ?? '');
        $target = get_real_path($path) . '/' . $folderName;
        
        if ($folderName && !file_exists($target)) {
            mkdir($target, DIR_PERMISSION, true);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Thư mục đã tồn tại hoặc tên không hợp lệ.']);
        }
        break;

    // 3. Xử lý Upload File (Đơn lẻ hoặc Hàng loạt)
    case 'upload':
        $targetDir = get_real_path($path, true);
        
        if (!empty($_FILES['files'])) {
            $uploadedCount = 0;
            $uploadedPaths = [];
            $errors = [];
            $files = $_FILES['files'];

            // Chuẩn hóa cấu trúc array của $_FILES
            $fileList = [];
            if (is_array($files['name'])) {
                foreach ($files['name'] as $i => $name) {
                    $fileList[] = [
                        'name'     => $name,
                        'tmp_name' => $files['tmp_name'][$i],
                        'error'    => $files['error'][$i],
                        'size'     => $files['size'][$i]
                    ];
                }
            } else {
                $fileList[] = $files;
            }

            foreach ($fileList as $file) {
                $fileName = $file['name'];

                // Check lỗi PHP Upload
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    switch ($file['error']) {
                        case UPLOAD_ERR_INI_SIZE:
                        case UPLOAD_ERR_FORM_SIZE:
                            $errors[] = "File \"{$fileName}\" vượt quá dung lượng tối đa cho phép của Server.";
                            break;
                        case UPLOAD_ERR_PARTIAL:
                            $errors[] = "File \"{$fileName}\" chỉ mới được tải lên một phần.";
                            break;
                        case UPLOAD_ERR_NO_FILE:
                            $errors[] = "Không có file nào được tải lên.";
                            break;
                        default:
                            $errors[] = "Lỗi không xác định khi tải file \"{$fileName}\".";
                            break;
                    }
                    continue;
                }

                // Kiểm tra đuôi file an toàn
                if (!is_allowed_extension($fileName)) {
                    $errors[] = "File \"{$fileName}\" có định dạng không được phép.";
                    continue;
                }

                // Kiểm tra Mime-Type thực tế (Magic Bytes)
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                if (!is_allowed_mime_type($file['tmp_name'], $ext)) {
                    $errors[] = "File \"{$fileName}\" có nội dung không khớp với định dạng tệp (.{$ext}).";
                    continue;
                }

                // Kiểm tra dung lượng theo cấu hình ứng dụng (MAX_SIZE_UPLOAD)
                if ($file['size'] > MAX_SIZE_UPLOAD * 1024 * 1024) {
                    $errors[] = "File \"{$fileName}\" vượt quá dung lượng tối đa (" . MAX_SIZE_UPLOAD . "MB).";
                    continue;
                }

                // Tiến hành lưu file
                $originalName = basename($fileName);

                // Nếu không cho ghi đè và file đã tồn tại -> Tạo tên mới
                if (!defined('OVERWRITE_ON_UPLOAD') || OVERWRITE_ON_UPLOAD === false) {
                    $originalName = get_unique_filename($targetDir, $originalName);
                }

                $dest = $targetDir . '/' . $originalName;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    if ($ext === 'svg') {
                        sanitize_svg_content($dest);
                    }
                    @chmod($dest, FILE_PERMISSION);
                    $uploadedCount++;
                    $uploadedPaths[] = $dest;
                } else {
                    $errors[] = "Không thể di chuyển file \"{$fileName}\" vào thư mục lưu trữ.";
                }
            }

            media_record_uploads($uploadedPaths, current_fm_user());

            if ($uploadedCount > 0) {
                $msg = "Đã tải lên {$uploadedCount} tệp thành công.";
                if (!empty($errors)) {
                    $msg .= " Lỗi: " . implode(' ', $errors);
                }
                echo json_encode(['status' => 'success', 'message' => $msg]);
            } else {
                $errorMessage = !empty($errors) ? implode(' ', $errors) : 'Tải lên thất bại.';
                echo json_encode(['status' => 'error', 'message' => $errorMessage]);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Dung lượng file vượt quá cấu hình post_max_size của PHP Server.']);
        }
        break;
    // 4. Xử lý Upload File bằng URL (AN TOÀN - CHỐNG SSRF & RCE)
    case 'upload_url':
        $fileUrl = filter_var($_POST['url'] ?? '', FILTER_VALIDATE_URL);
        $targetDir = get_real_path($path);

        if (!$fileUrl || !$targetDir) {
            echo json_encode(['status' => 'error', 'message' => 'URL hoặc thư mục không hợp lệ.']);
            break;
        }

        $parsedUrl = parse_url($fileUrl);
        $host = $parsedUrl['host'] ?? '';
        $port = $parsedUrl['port'] ?? ($parsedUrl['scheme'] === 'https' ? 443 : 80);

        if (empty($host)) {
            echo json_encode(['status' => 'error', 'message' => 'Tên miền không hợp lệ.']);
            break;
        }

        // Lấy danh sách IP từ Domain (Cả IPv4 & IPv6)
        $dnsRecords = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (empty($dnsRecords)) {
            echo json_encode(['status' => 'error', 'message' => 'Không thể phân giải tên miền URL.']);
            break;
        }

        $resolvedIp = null;
        foreach ($dnsRecords as $record) {
            $ipToCheck = $record['ip'] ?? $record['ipv6'] ?? '';
            if (is_public_ip($ipToCheck)) {
                $resolvedIp = $ipToCheck;
                break;
            }
        }

        // Nếu IP thuộc dải nội bộ/private -> CHẶN NGAY (Chống SSRF)
        if (!$resolvedIp) {
            echo json_encode(['status' => 'error', 'message' => 'URL thuộc dải mạng nội bộ bị cấm!']);
            break;
        }

        // Trích xuất phần mở rộng của file
        $urlPath = $parsedUrl['path'] ?? '';
        $rawFileName = basename($urlPath);
        $ext = strtolower(pathinfo($rawFileName, PATHINFO_EXTENSION));

        if (empty($ext) || !in_array($ext, ALLOWED_EXTENSIONS, true)) {
            echo json_encode(['status' => 'error', 'message' => 'Định dạng file từ URL không được phép.']);
            break;
        }

        // Tạo tên file mới an toàn ngẫu nhiên để chống RCE / Ghi đè file
        $safeFileName = bin2hex(random_bytes(8)) . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', pathinfo($rawFileName, PATHINFO_FILENAME)) . '.' . $ext;

        // BẮT ĐẦU CẤU HÌNH CURL CHUẨN VỚI CURLOPT_RESOLVE
        $ch = curl_init();
        
        $maxBytes = MAX_SIZE_UPLOAD * 1024 * 1024;

        // Tạo chuỗi định tuyến IP cho CURLOPT_RESOLVE: "domain:port:ip"
        $resolveRule = "{$host}:{$port}:{$resolvedIp}";

        curl_setopt_array($ch, [
            CURLOPT_URL            => $fileUrl, // Dùng URL gốc (https://phuchuymobile.com/...)
            CURLOPT_RESOLVE        => [$resolveRule], // Chỉ định cURL phân giải domain sang IP đã kiểm tra SSRF
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false, // Cấm chuyển hướng (Redirect SSRF Bypass)
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            CURLOPT_NOPROGRESS     => false,
            CURLOPT_PROGRESSFUNCTION => function($downloadSize, $downloaded) use ($maxBytes) {
                if ($downloaded > $maxBytes) {
                    return 1; // Ngắt cURL nếu vượt quá dung lượng cho phép
                }
                return 0;
            }
        ]);

        $fileContent = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode === 200 && $fileContent !== false) {
            if (strlen($fileContent) > MAX_SIZE_UPLOAD * 1024 * 1024) {
                echo json_encode(['status' => 'error', 'message' => 'Dung lượng file từ URL vượt quá giới hạn.']);
                break;
            }

            // Kiểm tra Mime-Type thực tế của buffer trước khi ghi đĩa
            if (!is_allowed_mime_type_stream($fileContent, $ext)) {
                echo json_encode(['status' => 'error', 'message' => 'Nội dung file từ URL không đúng định dạng cho phép.']);
                break;
            }

            // Nếu không cho ghi đè -> Kiểm tra và tạo tên file mới
            if (!defined('OVERWRITE_ON_UPLOAD') || OVERWRITE_ON_UPLOAD === false) {
                $safeFileName = get_unique_filename($targetDir, $safeFileName);
            }

            if (file_put_contents($targetDir . '/' . $safeFileName, $fileContent) !== false) {
                @chmod($targetDir . '/' . $safeFileName, FILE_PERMISSION);
                media_record_uploads([$targetDir . '/' . $safeFileName], current_fm_user());
                echo json_encode(['status' => 'success', 'message' => 'Tải về từ URL thành công.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Không thể lưu file trên máy chủ.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Không thể tải file từ URL (HTTP ' . $httpCode . ').']);
        }
        break;

    // 5. Dán (Copy / Move)
    case 'paste':
        $source = sanitize_path($_POST['source'] ?? ''); 
        $type = $_POST['type'] ?? 'copy'; 
        // Nếu JS gửi target_fldr (dán trực tiếp vào folder con) thì lấy target_fldr, 
        // ngược lại dùng $path mặc định từ Query URL ($fldr)
        $targetPath = $_POST['target_fldr'] ?? $path;
        $targetDir = get_real_path($targetPath, true);

        $srcPath = get_real_path($source); // Sử dụng get_real_path để đảm bảo an toàn
        $destPath = $targetDir . '/' . basename($source);

        if (!file_exists($srcPath)) {
            echo json_encode(['status' => 'error', 'message' => 'Nguồn không tồn tại.']);
            break;
        }

        if (!is_dir($srcPath) && !is_allowed_extension(basename($srcPath))) {
            echo json_encode(['status' => 'error', 'message' => 'File nguồn không hợp lệ.']);
            break;
        }

        // --- XỬ LÝ TRÙNG TÊN KHI DÁN TẠI CHỖ HOẶC ĐÃ TỒN TẠI FILE ---
        if (file_exists($destPath)) {
            // Nếu là Cut mà dán trùng vị trí gốc thì bỏ qua
            if ($type === 'cut' && $srcPath === $destPath) {
                echo json_encode(['status' => 'success', 'message' => 'Vị trí dán trùng vị trí gốc.']);
                break;
            }

            // Nếu không cho phép ghi đè (hoặc đang là thao tác Copy) -> Tự động đổi tên mới
            if (!defined('OVERWRITE_ON_UPLOAD') || OVERWRITE_ON_UPLOAD === false || $type === 'copy') {
                $uniqueName = get_unique_filename($targetDir, basename($destPath));
                $destPath = $targetDir . '/' . $uniqueName;
            }
        }

        if ($type === 'cut') {
            // Di chuyển file/folder
            purge_thumbnails($srcPath);
            if (rename($srcPath, $destPath)) {
                media_move_uploads($srcPath, $destPath);
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Không thể di chuyển.']);
            }
        } else {
            // Copy đệ quy với tên mới đã được đổi
            if (copy_recursive($srcPath, $destPath)) {
                media_move_uploads($srcPath, $destPath, true);
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Không thể sao chép.']);
            }
        }
        break;
  
    // 6. Đổi tên File / Folder
    case 'rename':
        $oldName = sanitize_path($_POST['oldName'] ?? '');
        $newName = sanitize_path($_POST['newName'] ?? '');
        $base = get_real_path($path);
        
        $oldFilePath = $base . '/' . $oldName;

        if (!file_exists($oldFilePath)) {
            echo json_encode(['status' => 'error', 'message' => 'File hoặc thư mục cũ không tồn tại.']);
            break;
        }

        // Nếu là File, ép giữ nguyên phần mở rộng (Extension) gốc để chống bypass RCE
        if (!is_dir($oldFilePath)) {
            $oldExt = strtolower(pathinfo($oldName, PATHINFO_EXTENSION));
            $newExt = strtolower(pathinfo($newName, PATHINFO_EXTENSION));

            // Tự động bổ sung đuôi file gốc nếu người dùng không nhập đuôi
            if (empty($newExt) && !empty($oldExt)) {
                $newName .= '.' . $oldExt;
                $newExt = $oldExt;
            }

            if ($oldExt !== $newExt) {
                echo json_encode(['status' => 'error', 'message' => 'Không được phép thay đổi định dạng (đuôi) file!']);
                break;
            }

            if (!is_allowed_extension($newName)) {
                echo json_encode(['status' => 'error', 'message' => 'Tên hoặc đuôi file mới không hợp lệ.']);
                break;
            }
        }

        if ($oldName && $newName) purge_thumbnails($oldFilePath);

        if ($oldName && $newName && rename($oldFilePath, $base . '/' . $newName)) {
            media_move_uploads($oldFilePath, $base . '/' . $newName);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Đổi tên thất bại.']);
        }
        break;

    // 7. Xóa File / Folder: chuyển vào thùng rác
    case 'delete':
        $name = sanitize_path($_POST['name'] ?? '');
        $target = get_real_path($path) . '/' . $name;
        
        if ($name && basename($name) !== '.' && trash_put($target, current_fm_user())) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Xóa thất bại.']);
        }
        break;

    // 8. Thùng rác
    case 'trash_list':
        echo json_encode(['status' => 'success', 'data' => trash_list()]);
        break;

    case 'trash_restore':
        $restored = trash_restore($_POST['id'] ?? '');
        echo json_encode($restored !== false
            ? ['status' => 'success', 'path' => $restored]
            : ['status' => 'error', 'message' => 'Không khôi phục được.']);
        break;

    case 'trash_delete':
        // id = "all": dọn sạch thùng rác
        $id = $_POST['id'] ?? '';
        $failed = 0;
        foreach ($id === 'all' ? array_column(trash_list(), 'id') : [$id] as $trashId) {
            if (!trash_delete($trashId)) $failed++;
        }
        echo json_encode($failed ? ['status' => 'error', 'message' => 'Không xóa hẳn được.'] : ['status' => 'success']);
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Hành động không hợp lệ.']);
        break;
}