<?php
if (!defined('BM_MEDIA_ACCESS')) {
    http_response_code(403);
    exit('403 Forbidden - Direct access not allowed');
}

/**
 * Sổ ghi của FileManager: ai tải file lên và những gì đang nằm trong thùng rác.
 * Lưu ở MEDIA_DATA_DIR/index.json:
 *   uploads: { "post/a.webp": { id, name, time } }
 *   trash:   { "<mã>": { path, time, user, size, uploads } }
 * File bị xóa nằm ở MEDIA_DATA_DIR/trash/<mã>/<tên file>, ngoài uploads/ nên không mở được từ website.
 */

/** Đọc sổ. Truyền $change để sửa: hàm nhận sổ (tham chiếu), sửa xong được lưu lại */
function media_index($change = null) {
    $empty = ['uploads' => [], 'trash' => []];
    $file = MEDIA_DATA_DIR . '/index.json';
    if (!$change && !is_file($file)) return $empty;

    if (!is_dir(MEDIA_DATA_DIR)) @mkdir(MEDIA_DATA_DIR, DIR_PERMISSION, true);
    $handle = @fopen($file, $change ? 'c+' : 'r');
    if (!$handle) return $empty;

    // Khóa để hai người thao tác cùng lúc không ghi đè nhau
    flock($handle, $change ? LOCK_EX : LOCK_SH);
    $index = array_merge($empty, json_decode((string) stream_get_contents($handle), true) ?: []);

    if ($change) {
        $change($index);
        $json = json_encode($index, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, $json);
        fflush($handle);
    }

    flock($handle, LOCK_UN);
    fclose($handle);
    return $index;
}

/** Đường dẫn tính từ uploads/, dùng làm khóa trong sổ */
function media_rel_path($fullPath) {
    $root = str_replace('\\', '/', realpath(UPLOAD_DIR));
    return ltrim(substr(str_replace('\\', '/', $fullPath), strlen($root)), '/');
}

/** Ghi người đang đăng nhập là người tải các file này lên */
function media_record_uploads($fullPaths, $user) {
    if (!$fullPaths || !$user) return;

    media_index(function (&$index) use ($fullPaths, $user) {
        foreach ($fullPaths as $path) {
            $index['uploads'][media_rel_path($path)] = $user + ['time' => time()];
        }
    });
}

/** Lấy các dòng của một file, hoặc của mọi file trong thư mục: ['' hoặc '/con/a.webp' => người tải lên] */
function media_uploads_of($uploads, $path) {
    $found = [];
    foreach ($uploads as $key => $user) {
        $key = (string) $key;
        if ($key === $path || strpos($key, $path . '/') === 0) $found[substr($key, strlen($path))] = $user;
    }
    return $found;
}

/** Mọi file trong thư mục, hoặc chính file đó */
function media_files($target) {
    if (!is_dir($target)) return [$target];

    $files = [];
    foreach (array_diff(scandir($target), ['.', '..']) as $name) array_push($files, ...media_files($target . '/' . $name));
    return $files;
}

/** File này, hoặc mọi file trong thư mục này, đều do $userId tải lên */
function media_is_owner($target, $userId) {
    static $uploads = null;
    $uploads ??= media_index()['uploads'];

    foreach (media_files(realpath($target)) as $file) {
        if (($uploads[media_rel_path($file)]['id'] ?? null) !== $userId) return false;
    }
    return true;
}

/** Đổi tên, di chuyển thì người tải lên đi theo file */
function media_move_uploads($from, $to) {
    $from = media_rel_path($from);
    $to = media_rel_path($to);
    if (!media_uploads_of(media_index()['uploads'], $from)) return;

    media_index(function (&$index) use ($from, $to) {
        foreach (media_uploads_of($index['uploads'], $from) as $rest => $user) {
            unset($index['uploads'][$from . $rest]);
            $index['uploads'][$to . $rest] = $user;
        }
    });
}

/* ------------------------------------------------------------- Thùng rác */

/** Vị trí trên đĩa của một mục trong thùng rác, null nếu không có */
function trash_file($id, $item) {
    $file = MEDIA_DATA_DIR . '/trash/' . $id . '/' . basename($item['path']);
    return file_exists($file) ? $file : null;
}

/** Tác giả, cộng tác viên chỉ thấy những gì chính mình đã xóa */
function trash_visible($item) {
    return fm_can('delete') && (!fm_own_files_only() || ($item['user']['id'] ?? null) === fm_user()['user_id']);
}

/** Tìm mục theo mã người dùng gửi lên: [mã, mục, file] */
function trash_find($id) {
    $item = is_string($id) ? (media_index()['trash'][$id] ?? null) : null;
    $file = $item && trash_visible($item) ? trash_file($id, $item) : null;
    return $file ? [$id, $item, $file] : null;
}

function trash_put($target, $user) {
    if (!file_exists($target)) return false;

    $target = realpath($target);
    $path = media_rel_path($target);
    if ($path === '') return false;

    $id = date('YmdHis') . '-' . bin2hex(random_bytes(4));
    $dir = MEDIA_DATA_DIR . '/trash/' . $id;
    if (!@mkdir($dir, DIR_PERMISSION, true)) return false;

    $size = media_size($target);
    purge_thumbnails($target);
    if (!@rename($target, $dir . '/' . basename($path))) {
        @rmdir($dir);
        return false;
    }

    media_index(function (&$index) use ($id, $path, $size, $user) {
        $uploads = media_uploads_of($index['uploads'], $path);
        foreach ($uploads as $rest => $_) unset($index['uploads'][$path . $rest]);
        $index['trash'][$id] = ['path' => $path, 'time' => time(), 'user' => $user, 'size' => $size, 'uploads' => $uploads];
    });
    return true;
}

/** Trả về đường dẫn sau khi khôi phục (đổi tên nếu chỗ cũ đã có file khác), false nếu lỗi */
function trash_restore($id) {
    if (!$found = trash_find($id)) return false;
    [$id, $item, $file] = $found;

    $folder = dirname($item['path']);
    $dir = UPLOAD_DIR . ($folder === '.' ? '' : '/' . $folder);
    if (!is_dir($dir) && !@mkdir($dir, DIR_PERMISSION, true)) return false;
    $dir = realpath($dir);

    $target = $dir . '/' . get_unique_filename($dir, basename($item['path']));
    purge_thumbnails($file);
    if (!@rename($file, $target)) return false;
    @rmdir(dirname($file));

    $path = media_rel_path($target);
    media_index(function (&$index) use ($id, $item, $path) {
        unset($index['trash'][$id]);
        foreach ($item['uploads'] as $rest => $user) $index['uploads'][$path . $rest] = $user;
    });
    return $path;
}

/** Xóa hẳn, không lấy lại được */
function trash_delete($id) {
    if (!$found = trash_find($id)) return false;
    [$id, , $file] = $found;

    purge_thumbnails($file);
    if (!delete_recursive($file)) return false;
    @rmdir(dirname($file));

    media_index(function (&$index) use ($id) {
        unset($index['trash'][$id]);
    });
    return true;
}

/** Danh sách cho giao diện, mới xóa đứng trước */
function trash_list() {
    $list = [];
    foreach (media_index()['trash'] as $id => $item) {
        if (!trash_visible($item) || !$file = trash_file($id, $item)) continue;

        $list[] = [
            'id'       => $id,
            'name'     => basename($item['path']),
            'path'     => $item['path'],
            'folder'   => is_dir($file),
            'image'    => is_file($file) && is_image_file($file),
            'size'     => format_bytes($item['size']),
            'deleted'  => date('d/m/Y H:i', $item['time']),
            'user'     => $item['user']['name'] ?? null,
            'uploader' => $item['uploads']['']['name'] ?? null,
            'time'     => $item['time'],
        ];
    }
    usort($list, fn ($a, $b) => $b['time'] <=> $a['time'] ?: strcmp($b['id'], $a['id']));
    return $list;
}

function trash_count() {
    $trash = media_index()['trash'];
    return count(array_filter(array_keys($trash), fn ($id) => trash_visible($trash[$id]) && trash_file($id, $trash[$id]) !== null));
}

function is_image_file($file) {
    return in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'avif', 'ico'], true);
}

function media_size($target) {
    if (!is_dir($target)) return filesize($target);

    $size = 0;
    foreach (array_diff(scandir($target), ['.', '..']) as $file) $size += media_size($target . '/' . $file);
    return $size;
}
