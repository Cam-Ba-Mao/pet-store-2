<?php
define('BM_MEDIA_ACCESS', true);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/media_index.php';
require_once __DIR__ . '/config/validate_cookie.php';

// Xác thực cookie token đối với tất cả các API request
validate_fm_cookie();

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

const INVALID_NAME = 'Tên không hợp lệ: không dùng / \\ < > : " | ? * và không bắt đầu hoặc kết thúc bằng dấu chấm.';
const MISSING_FOLDER = 'Thư mục này không còn tồn tại.';

// Quyền cần có cho từng hành động
$permissions = [
    'create_folder' => 'create', 'upload' => 'create', 'upload_url' => 'create',
    'paste'         => ($_POST['type'] ?? '') === 'cut' ? 'edit' : 'create',
    'rename'        => 'edit',
    'delete'        => 'delete', 'trash_list' => 'delete', 'trash_restore' => 'delete',
    'trash_delete'  => 'purge',
];
if (!fm_can($permissions[$action] ?? 'index')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện thao tác này.']);
    exit;
}

const NOT_OWNER = 'Bạn chỉ được sửa, xóa file do chính mình tải lên.';

switch ($action) {
    // 1. Lấy danh sách File / Folder (Có hỗ trợ phân trang)
    case 'list':
        $page  = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 60;

        // 🔍 Kiểm tra tính hợp lệ của BASE_URL trước khi render
        $baseUrlCheck = check_base_url_validity();

        // Lọc và sắp xếp trên cả thư mục rồi mới chia trang.
        // type: loại file mà nơi mở FileManager yêu cầu (vd: chọn ảnh đại diện), filter: nút Lọc người dùng đang bấm
        $allItems = filter_items(
            scan_directory($path),
            [(string) ($_GET['type'] ?? ''), (string) ($_GET['filter'] ?? '')],
            trim((string) ($_GET['q'] ?? ''))
        );
        sort_items($allItems, $_GET['sort'] ?? 'name', ($_GET['order'] ?? '') === 'desc');

        $totalItems = count($allItems);
        $totalPages = ceil($totalItems / $limit);

        // Cắt mảng lấy danh sách items theo trang
        $offset = ($page - 1) * $limit;
        $pagedItems = add_image_details(array_slice($allItems, $offset, $limit), $path);

        // Người tải lên, hiện trong hộp thoại xóa
        $uploads = media_index()['uploads'];
        $prefix = sanitize_path($path) === '' ? '' : sanitize_path($path) . '/';
        $folder = get_real_path($path);
        foreach ($pagedItems as &$item) {
            $item['can_edit'] = fm_can('edit', $folder . '/' . $item['name']);
            $item['can_delete'] = fm_can('delete', $folder . '/' . $item['name']);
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
        $base = get_real_path($path, true);

        if (!$base || !is_valid_name($folderName)) {
            echo json_encode(['status' => 'error', 'message' => INVALID_NAME]);
        } elseif (file_exists($base . '/' . $folderName)) {
            echo json_encode(['status' => 'error', 'message' => 'Thư mục hoặc file này đã tồn tại.']);
        } elseif (@mkdir($base . '/' . $folderName, DIR_PERMISSION)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Không tạo được thư mục.']);
        }
        break;

    // 3. Xử lý Upload File (Đơn lẻ hoặc Hàng loạt)
    case 'upload':
        $targetDir = get_real_path($path, true);

        if (!$targetDir) {
            echo json_encode(['status' => 'error', 'message' => MISSING_FOLDER]);
        } elseif (!empty($_FILES['files'])) {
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
                // Bỏ ký tự đặc biệt của ổ đĩa và HTML khỏi tên file
                $originalName = preg_replace('/[<>:"\/\\\\|?*\x00-\x1f]/', '-', basename($fileName));

                // Nếu không cho ghi đè và file đã tồn tại -> Tạo tên mới
                if (!OVERWRITE_ON_UPLOAD || !fm_can('edit', $targetDir . '/' . $originalName)) {
                    $originalName = get_unique_filename($targetDir, $originalName);
                }

                $dest = $targetDir . '/' . $originalName;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    if ($ext === 'svg' && !sanitize_svg_content($dest)) {
                        @unlink($dest);
                        $errors[] = "File \"{$fileName}\" không phải ảnh SVG hợp lệ.";
                        continue;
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
        $targetDir = get_real_path($path, true);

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
                if ($ext === 'svg' && !sanitize_svg_content($targetDir . '/' . $safeFileName)) {
                    @unlink($targetDir . '/' . $safeFileName);
                    echo json_encode(['status' => 'error', 'message' => 'File từ URL không phải ảnh SVG hợp lệ.']);
                    break;
                }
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

        $srcPath = $source === '' ? null : get_real_path($source);

        if (!$srcPath || $srcPath === realpath(UPLOAD_DIR)) {
            echo json_encode(['status' => 'error', 'message' => 'File hoặc thư mục cần dán không còn tồn tại.']);
            break;
        }

        if (!$targetDir) {
            echo json_encode(['status' => 'error', 'message' => MISSING_FOLDER]);
            break;
        }

        if ($type === 'cut' && !fm_can('edit', $srcPath)) {
            echo json_encode(['status' => 'error', 'message' => NOT_OWNER]);
            break;
        }

        // Dán vào chính nó thì thư mục lồng nhau không dừng
        if (is_dir($srcPath) && is_inside($targetDir, $srcPath)) {
            echo json_encode(['status' => 'error', 'message' => 'Không thể dán thư mục vào bên trong chính nó.']);
            break;
        }

        // Cắt rồi dán lại đúng chỗ cũ: không có gì để làm
        if ($type === 'cut' && dirname($srcPath) === $targetDir) {
            echo json_encode(['status' => 'success']);
            break;
        }

        $destPath = $targetDir . '/' . basename($srcPath);

        if (!is_dir($srcPath) && !is_allowed_extension(basename($srcPath))) {
            echo json_encode(['status' => 'error', 'message' => 'File nguồn không hợp lệ.']);
            break;
        }

        // --- XỬ LÝ TRÙNG TÊN KHI DÁN TẠI CHỖ HOẶC ĐÃ TỒN TẠI FILE ---
        if (file_exists($destPath)) {
            // Nếu không cho phép ghi đè (hoặc đang là thao tác Copy) -> Tự động đổi tên mới
            if (!OVERWRITE_ON_UPLOAD || $type === 'copy' || !fm_can('edit', $destPath)) {
                $uniqueName = get_unique_filename($targetDir, basename($destPath));
                $destPath = $targetDir . '/' . $uniqueName;
            }
        }

        if ($type === 'cut') {
            // Di chuyển file/folder
            purge_thumbnails($srcPath);
            if (@rename($srcPath, $destPath)) {
                media_move_uploads($srcPath, $destPath);
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Không thể di chuyển.']);
            }
        } else {
            // Copy đệ quy với tên mới đã được đổi
            if (copy_recursive($srcPath, $destPath)) {
                // Bản sao là của người vừa sao chép
                media_record_uploads(media_files(realpath($destPath)), current_fm_user());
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

        if (!$base || $oldName === '' || basename($oldName) === '.' || !file_exists($oldFilePath)) {
            echo json_encode(['status' => 'error', 'message' => 'File hoặc thư mục cũ không tồn tại.']);
            break;
        }

        if (!fm_can('edit', $oldFilePath)) {
            echo json_encode(['status' => 'error', 'message' => NOT_OWNER]);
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

        if (!is_valid_name($newName)) {
            echo json_encode(['status' => 'error', 'message' => INVALID_NAME]);
            break;
        }

        // Không đè lên file có sẵn. Chỉ đổi chữ hoa / thường thì trên Windows vẫn là file đó, cho đổi
        $newFilePath = $base . '/' . $newName;
        if (file_exists($newFilePath) && realpath($newFilePath) !== realpath($oldFilePath)) {
            echo json_encode(['status' => 'error', 'message' => "Đã có \"{$newName}\" trong thư mục này, hãy chọn tên khác."]);
            break;
        }

        purge_thumbnails($oldFilePath);

        if (@rename($oldFilePath, $newFilePath)) {
            media_move_uploads($oldFilePath, $newFilePath);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Đổi tên thất bại.']);
        }
        break;

    // 7. Xóa File / Folder: chuyển vào thùng rác
    case 'delete':
        $name = sanitize_path($_POST['name'] ?? '');
        $base = get_real_path($path);

        if ($base && $name && file_exists($base . '/' . $name) && !fm_can('delete', $base . '/' . $name)) {
            echo json_encode(['status' => 'error', 'message' => NOT_OWNER]);
        } elseif ($base && $name && basename($name) !== '.' && trash_put($base . '/' . $name, current_fm_user())) {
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