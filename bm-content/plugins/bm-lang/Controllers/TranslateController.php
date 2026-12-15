<?php 
namespace BmContent\Plugins\BmLang\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;

class TranslateController extends BaseController
{
    public function edit(Request $request)
    {
        $themeDir = get_template_directory();

        // 1. Quét lấy danh sách tất cả ngôn ngữ & files hiện có trong theme
        $languages = [];
        $filesByLang = [];

        // Tìm tất cả các thư mục ngôn ngữ
        $langDirs = glob($themeDir . 'lang/*', GLOB_ONLYDIR);
        foreach ($langDirs as $dir) {
            $code = basename($dir);
            $languages[] = $code;

            // Lấy danh sách file .php trong từng thư mục ngôn ngữ
            $phpFiles = glob($dir . '/*.php');
            $filesByLang[$code] = array_map(function ($f) {
                return basename($f, '.php');
            }, $phpFiles);
        }

        // 2. Lấy ngôn ngữ & file được chọn từ Request (hoặc lấy mặc định)
        $lang = $request->input('lang', $languages[0] ?? 'vi');
        
        // Lấy danh sách file của ngôn ngữ hiện tại
        $availableFiles = $filesByLang[$lang] ?? [];
        $file = $request->input('file', $availableFiles[0] ?? 'auth');

        $path = theme_lang_path($lang, $file);

        if (!$path || !file_exists($path)) {
            // Nếu không tìm thấy file, fallback lấy file đầu tiên khả dụng
            if (!empty($availableFiles)) {
                $file = $availableFiles[0];
                $path = theme_lang_path($lang, $file);
            } else {
                abort(404, 'Không tìm thấy file ngôn ngữ.');
            }
        }

        // Lấy nội dung file dạng string
        $fileContent = file_get_contents($path);

        // Giữ nguyên block comment
        preg_match('#/\*\*.*?\*/#s', $fileContent, $matches);
        $headerComment = $matches[0] ?? '';

        // Load nội dung return
        $data = include $path;

        return view('bm-lang::translate.edit', compact(
            'lang', 
            'file', 
            'data', 
            'headerComment', 
            'languages', 
            'filesByLang', 
            'availableFiles'
        ));
    }

    public function save(Request $request)
    {
        $lang = $request->input('lang');
        $file = $request->input('file');
        $translations = $request->input('translations', []);
        $headerComment = $request->input('header_comment', '');

        // Tự động cập nhật ngày trong dòng @Date upgrade
        $headerComment = preg_replace_callback(
            '/(@Date upgrade\s*:\s*)(\d{2}\/\d{2}\/\d{4})(.*)/i',
            function ($matches) {
                $today = date('d/m/Y');
                return $matches[1] . $today . $matches[3];
            },
            $headerComment
        );

        // Ghép lại nội dung file PHP
        $export = "<?php\n\n" . trim($headerComment) . "\n\nreturn " . var_export($translations, true) . ";\n";
        $path = theme_lang_path($lang, $file);

        // Đảm bảo thư mục tồn tại
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        // Ghi file và kiểm tra lỗi
        $result = @file_put_contents($path, $export);
        if ($result === false) {
            return back()->with('error', 'Không thể ghi file ngôn ngữ.');
        }

        return redirect(admin_url('bm-lang/translate', 'edit', ['lang' => $lang, 'file' => $file]))->with('success', 'Đã lưu thành công!');
    }

    /**
     * Quét, thêm Key mới và XÓA Key không còn tồn tại trong Theme
     */
    public function sync(Request $request)
    {
        $themeDir = get_template_directory();
        
        // 1. Tìm tất cả các file .php / .blade.php trong Theme
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($themeDir)
        );

        $keysFound = [];

        // Regex bắt pattern dạng: __('theme::filename.Key') hoặc __("theme::filename.Key")
        $pattern = '/__\(\s*[\'"]theme::([a-zA-Z0-9_\-]+)\.([^\'"]+)[\'"]\s*\)/u';

        foreach ($files as $file) {
            if ($file->isFile() && in_array($file->getExtension(), ['php'])) {
                $content = file_get_contents($file->getPathname());
                
                if (preg_match_all($pattern, $content, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $match) {
                        $fileName = $match[1]; // Ví dụ: global, auth,...
                        $keyName  = $match[2]; // Ví dụ: 'Không tìm thấy bài viết nào'

                        // Lưu danh sách key còn dùng theo từng file
                        $keysFound[$fileName][$keyName] = true;
                    }
                }
            }
        }

        // 2. Lấy danh sách tất cả các ngôn ngữ (de, en, ja, vi...)
        $langDirs = glob($themeDir . 'lang/*', GLOB_ONLYDIR);
        $countAdded = 0;
        $countDeleted = 0;

        foreach ($langDirs as $dir) {
            $langCode = basename($dir);

            // A. Xử lý các file lang HIỆN CÓ trong ổ đĩa
            $existingPhpFiles = glob($dir . '/*.php');
            foreach ($existingPhpFiles as $filePath) {
                $file = basename($filePath, '.php');

                $fileContent = file_get_contents($filePath);
                preg_match('#/\*\*.*?\*/#s', $fileContent, $headerMatches);
                $headerComment = $headerMatches[0] ?? '';

                $existingData = include $filePath;
                if (!is_array($existingData)) {
                    $existingData = [];
                }

                // Lấy danh sách key còn tồn tại trong code của file này
                $validKeysInCode = $keysFound[$file] ?? [];

                $isUpdated = false;

                // 1. XÓA KEY THỪA: Duyệt qua các key trong file lang, nếu không có trong code thì unset
                foreach ($existingData as $key => $val) {
                    if (!isset($validKeysInCode[$key])) {
                        unset($existingData[$key]);
                        $isUpdated = true;
                        $countDeleted++;
                    }
                }

                // 2. THÊM KEY MỚI: Duyệt qua các key tìm thấy trong code, nếu file lang chưa có thì thêm
                foreach ($validKeysInCode as $key => $dummy) {
                    if (!array_key_exists($key, $existingData)) {
                        $existingData[$key] = $key; // Mặc định val = key
                        $isUpdated = true;
                        $countAdded++;
                    }
                }

                // Nếu có sự thay đổi (thêm hoặc xóa) thì ghi lại file
                if ($isUpdated) {
                    $this->writeLangFile($filePath, $headerComment, $existingData);
                }
            }

            // B. Xử lý trường hợp: Có file mới xuất hiện trong code nhưng chưa có file .php trong folder lang
            foreach ($keysFound as $file => $keys) {
                $filePath = theme_lang_path($langCode, $file);
                if (!file_exists($filePath)) {
                    $dirPath = dirname($filePath);
                    if (!is_dir($dirPath)) {
                        mkdir($dirPath, 0777, true);
                    }
                    $headerComment = "/**\n * @Name: lang " . ucfirst($file) . "\n */";
                    $newData = [];
                    foreach ($keys as $k => $dummy) {
                        $newData[$k] = $k;
                        $countAdded++;
                    }
                    $this->writeLangFile($filePath, $headerComment, $newData);
                }
            }
        }

        return back()->with('success', "Đã đồng bộ thành công! (Thêm mới: {$countAdded} key | Đã xóa: {$countDeleted} key thừa)");
    }

    /**
     * Hàm phụ trợ ghi file Lang PHP
     */
    private function writeLangFile($path, $headerComment, array $data)
    {
        $export = "<?php\n\n" . trim($headerComment) . "\n\nreturn " . var_export($data, true) . ";\n";
        file_put_contents($path, $export);
    }
}
