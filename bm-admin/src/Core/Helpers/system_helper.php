<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\HtmlString;

if (!function_exists('admin_url')) {
    function admin_url($taxonomy = '', $action = '', $params = '')
    {
        $admin_url = 'bm-admin';
        $module = '';
        $subModule = '';

        // Nếu taxonomy dạng "post_category", tách ra module và subModule
        if ($taxonomy) {
            if (strpos($taxonomy, '_') !== false) {
                [$module, $subModule] = explode('_', $taxonomy, 2);
            } else {
                $module = $taxonomy;
            }
        }

        // Module
        if ($module) {
            $admin_url .= '/' . $module;
        }

        // SubModule
        if ($subModule) {
            $admin_url .= '/' . $subModule;
        }

        // Action
        if ($action && $action !== 'index' && $action !== $subModule) {
            $admin_url .= '/' . $action;
        }

        // Params
        if ($params) {
            if (is_array($params)) {
                $admin_url .= '?' . http_build_query($params);
            } else {
                if ($params !== 'index') {
                    $flash = substr($params, 0, 1);
                    switch ($flash) {
                        default:
                            $admin_url .= '/' . $params; // bm-admin/page/3
                            break;
                        case '?':
                            $admin_url .= $params; // bm-admin/page?foo=bar
                            break;
                        case '&':
                            $params = substr($params, 1);
                            $admin_url .= '?' . $params; // bm-admin/page?foo=bar
                            break;
                    }
                }
            }
        }

        $admin_url = url($admin_url);
        return new HtmlString(apply_filters('admin_url', $admin_url));
    }
}

if (! function_exists('str_empty')) {
    /**
     * @param $str  Giá trị chuỗi cần kiểm tra
     * @param $val  Giá trị trả về nếu $str rỗng (mặc định: null)
     */
    function str_empty($str, $val = null) {
        return $str ? $str : $val;
    }
}

if (!function_exists('menu_title')) {
    function menu_title($menu) {
        return app()->getLocale() === 'en' && isset($menu->title_en) ? $menu->title_en : $menu->title;
    }
}

if (!function_exists('_stringify_attributes')) {
    function _stringify_attributes($attributes, $js = false)
    {
        $atts = '';

        if (empty($attributes)) {
            return $atts;
        }

        if (is_string($attributes)) {
            return ' ' . $attributes;
        }

        $attributes = (array) $attributes;

        foreach ($attributes as $key => $val) {

            // JS inline attributes (core logic giữ nguyên)
            if ($js) {
                $atts .= $key . '=' . $val . ',';
                continue;
            }

            // BOOLEAN ATTRIBUTES -> chỉ in tên attribute
            if ($val === true) {
                $atts .= ' ' . $key;
                continue;
            }

            // Bỏ attribute nếu là false hoặc null
            if ($val === false || $val === null) {
                continue;
            }

            // Các attribute bình thường
            $atts .= ' ' . $key . '="' . htmlspecialchars($val, ENT_QUOTES) . '"';
        }

        return rtrim($atts, ',');
    }
}

if ( ! function_exists('anchor'))
{
    /**
     * Anchor Link
     *
     * Creates an anchor based on the local URL.
     *
     * @param	string	the URL
     * @param	string	the link title
     * @param	mixed	any attributes
     * @return	string
     */
    function anchor($uri = '', $title = '', $attributes = '')
    {
        $title = (string) $title;

        if (! strpos($uri, '://') and ! strstr($uri, '#')) {
            $uri = sprintf('https://%s/', $uri);
        }

        if ($title === '')
        {
            $title = $uri;
        }

        if ($attributes !== '')
        {
            $attributes = _stringify_attributes($attributes);
        }

        return '<a href="'.$uri.'"'.$attributes.'>'.$title.'</a>';
    }
}

// str_wrap
if(! function_exists('str_wrap'))
{
    /**
     * @param: $str
     * @param: $extra
     * @param: $elm
     *
     */
    function str_wrap($str, $attributes = array(), $elm = 'div')
    {
        if(isset($attributes['el'])) {
            $elm = $attributes['el'];
            unset($attributes['el']);
        }
        $str = is_array($str) ? implode($str) : $str;
        return '<'.$elm._stringify_attributes($attributes).'>'.$str.'</'.$elm.'>';
    }
}

if (!function_exists('sort_column'))
{
    /**
     * @param string $sort     Tên cột sắp xếp
     * @param string $label    Nhãn hiển thị
     * @param string|array $order Thứ tự (asc|desc)
     */
    function sort_column($sort, $label, $order = 'asc')
    {
        $param = $_GET;
        $order = is_array($order) ? implode($order) : $order;
        $order = str_empty($order, 'asc');

        // Đảo ngược thứ tự khi click
        switch ($order) {
            case 'desc':
                $order = 'asc';
                break;
            case 'asc':
            default:
                $order = 'desc';
                break;
        }

        $class = sprintf('sorted %s', $order);
        $param = array_merge($param, ['orderby' => $sort, 'order' => $order]);
        $query = http_build_query($param);
        $link = admin_url(TAXONOMY, TYPENOW) . '?' . $query;

        return anchor($link, $label, ['class' => $class]);
    }
}

if(! function_exists('get_folder_upload')) {
    function get_folder_upload($module = '') {
        $folderUpload = get_option('folder_upload');
        
        // Nếu $module trống, ta cho phép apply filter nhưng ưu tiên nếu không có module thì để rỗng
        $folderUpload = apply_filters('admin_folder_upload', $folderUpload, $module);
        
        // Nếu để trống $module và option là 'none' (hoặc bạn muốn ép về gốc)
        if (empty($module)) {
            $folderUpload = '';
        } else {
            if($folderUpload == 'none') {
                $folderUpload = $module;
            } else {
                $folderUpload = $module . '/' . date($folderUpload);
            }
        }

        $uploadPath = upload_path($folderUpload);
        
        // Chỉ tiến hành mkdir nếu đường dẫn $folderUpload khác rỗng
        if (!empty($folderUpload) && !file_exists($uploadPath)) {
            @mkdir($uploadPath, 0777, true);
        }
        
        return $folderUpload;
    }
}

if (!function_exists('form_field_upload')) {
    function form_field_upload($name, $value = '', $folderUpload = null, $id = null) {
        // Nếu không truyền $id, tự động sinh dựa trên name (giữ tính tương thích cũ)
        if (!$id) {
            $id = str_replace(['[', ']', '-'], '_', $name);
            $id = str_replace('__', '_', $id);
            $id = rtrim($id, '_');
        }
        return view('admin::components._upload_img', compact('name', 'value', 'id', 'folderUpload'));
    }
}

if (!function_exists('admin_table_list')) {
    function admin_table_list($data, $options = []) {
        return view('admin::components._admin_table_list', [
            'data' => $data,
            'options' => $options
        ]);
    }
}

if (!function_exists('admin_context')) {
    function admin_context($key = null, $value = null, $module = null) {
        static $data = [];

        if (!$module) {
            $module = defined('PAGENOW') ? PAGENOW : 'global';
        }

        // ✅ Truyền mảng dữ liệu
        if (is_array($key)) {
            foreach ($key as $k => $v) {
                $data[$module][$k] = $v;
            }
            return;
        }

        // ✅ Truyền 1 cặp key - value
        if (!is_null($key) && !is_null($value)) {
            $data[$module][$key] = $value;
            return;
        }

        // ✅ Lấy toàn bộ context
        if (is_null($key)) {
            return $data[$module] ?? [];
        }

        // ✅ Lấy giá trị theo key
        return $data[$module][$key] ?? null;
    }
}

if (!function_exists('is_admin')) {
    function is_admin()
    {   
        return config(__function__) ?? false;
    }
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

if (!function_exists('bm_has_table')) {
    /**
     * Kiểm tra bảng tồn tại trong Runtime Memory (tránh query lặp lại trong 1 request)
     */
    function bm_has_table(string $table, bool $forget = false): bool
    {
        static $memoryCache = null;

        // Lần đầu: lấy tên mọi bảng bằng 1 truy vấn, thay vì hỏi từng bảng
        if ($memoryCache === null) {
            $memoryCache = [];
            try {
                $prefix = DB::getTablePrefix();
                $names  = DB::table(DB::raw('information_schema.tables'))
                    ->whereRaw('table_schema = schema()')
                    ->selectRaw('table_name as name')
                    ->pluck('name');

                foreach ($names as $name) {
                    if ($prefix === '' || str_starts_with($name, $prefix)) {
                        $memoryCache[substr($name, strlen($prefix))] = true;
                    }
                }
            } catch (\Throwable $e) {
                // Không lấy được danh sách thì hỏi từng bảng như bên dưới
            }
        }

        // Nếu gọi lệnh xóa cache
        if ($forget) {
            unset($memoryCache[$table]);
            return false;
        }

        // Lấy dữ liệu từ memory cache nếu đã kiểm tra trước đó
        if (isset($memoryCache[$table])) {
            return $memoryCache[$table];
        }

        try {
            $exists = Schema::hasTable($table);
        } catch (\Throwable $e) {
            $exists = false;
        }

        $memoryCache[$table] = $exists;

        return $exists;
    }
}

if (!function_exists('bm_forget_table_cache')) {
    /**
     * Xóa cache kiểm tra bảng khi Plugin Migration/Install tạo bảng mới
     */
    function bm_forget_table_cache(string $table): void
    {
        bm_has_table($table, true);
    }
}

if (!function_exists('downloadAndSaveThumbnail')) {
    /**
     * Tự động download ảnh từ URL bên ngoài và lưu vào thư mục local.
     * Giải quyết bài toán đa ngôn ngữ: Không tải lại nếu cùng URL ảnh gốc.
     *
     * @param string $src URL ảnh cần xử lý
     * @param string $folderType Loại thư mục upload (mặc định là 'post')
     * @return string Đường dẫn tương đối (e.g. 'post/abc.jpg') hoặc URL gốc nếu không xử lý
     */
    function downloadAndSaveThumbnail(string $src, string $folderType = 'post'): string
    {
        $src = trim($src);
        if (!$src) {
            return '';
        }

        // 1. Bỏ qua nếu là ảnh Base64
        if (Str::startsWith($src, 'data:image')) {
            return $src;
        }

        // 2. Nếu đã là đường dẫn tương đối nội bộ -> Trả về chính nó
        if (!preg_match('#^https?://#i', $src)) {
            return preg_replace('#^/?uploads/#i', '', $src);
        }

        // 3. Bỏ qua nếu chứa domain của trang web hiện tại
        $currentHost = parse_url(url('/'), PHP_URL_HOST);
        $imgHost = parse_url($src, PHP_URL_HOST);
        
        if ($imgHost === $currentHost) {
            $path = parse_url($src, PHP_URL_PATH);
            return preg_replace('#^/?uploads/#i', '', $path);
        }

        // 4. Định hình đường dẫn thư mục lưu trữ
        $subFolder = get_folder_upload($folderType);
        $relativePath = 'uploads/' . $subFolder;
        $fullPath = base_path($relativePath);

        if (!is_dir($fullPath)) {
            @mkdir($fullPath, 0755, true);
        }

        // 5. Lấy thông tin Header (Mime Type) trước để biết đuôi file mà không cần tải toàn bộ data
        $ch = curl_init($src);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_NOBODY         => true, // Chỉ lấy header, không tải body -> Tối ưu tốc độ cực cao
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT         => 5,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
        ]);
        curl_exec($ch);
        $mime = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if (!$mime || !str_starts_with($mime, 'image/')) {
            return $src; // Không phải ảnh hợp lệ
        }

        $ext = match ($mime) {
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
            default      => 'jpg'
        };

        // 6. Xử lý đặt tên file chuẩn từ URL gốc
        $basename = pathinfo(parse_url($src, PHP_URL_PATH), PATHINFO_FILENAME);
        if (!$basename) {
            $basename = $folderType . '-image';
        }
        $basename = Str::slug($basename);
        $originalFilename = $basename . '.' . $ext;

        // ✨ BƯỚC THAY ĐỔI QUAN TRỌNG CHO ĐA NGÔN NGỮ:
        // Nếu file nguyên bản từ URL này ĐÃ TỒN TẠI trên ổ cứng từ lần cào ngôn ngữ trước,
        // sử dụng luôn file đó, không cURL tải lại, không sinh đuôi -1, -2 nữa!
        if (file_exists($fullPath . '/' . $originalFilename)) {
            return $subFolder . '/' . $originalFilename;
        }

        // 7. Nếu chưa tồn tại file, tiến hành DOWNLOAD thực sự
        $ch = curl_init($src);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
        ]);
        $data = curl_exec($ch);
        curl_close($ch);

        if (!$data) {
            return $src;
        }

        // Trường hợp bất khả kháng: file trùng tên do 2 bài viết khác nhau hoàn toàn ở web ngoài trùng tên nhau,
        // lúc này ta mới dùng hàm băm unique để tránh ghi đè ảnh của bài khác.
        $filename = $originalFilename;
        if (function_exists('bm_unique_filename')) {
            $filename = bm_unique_filename($fullPath, $filename);
        } else {
            $i = 1;
            while (file_exists($fullPath . '/' . $filename)) {
                $filename = $basename . '-' . $i . '.' . $ext;
                $i++;
            }
        }

        // 8. Ghi file vào ổ cứng
        file_put_contents($fullPath . '/' . $filename, $data);

        return $subFolder . '/' . $filename;
    }
}

if (!function_exists('bm_unique_filename')) {
    function bm_unique_filename($dir, $filename)
    {
        $path = pathinfo($filename);
        $name = $path['filename'];
        $ext  = $path['extension'];

        $i = 1;
        while (file_exists($dir . '/' . $filename)) {
            $filename = $name . '-' . $i . '.' . $ext;
            $i++;
        }

        return $filename;
    }
}
