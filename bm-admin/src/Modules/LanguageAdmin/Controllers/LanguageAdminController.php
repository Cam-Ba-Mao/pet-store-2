<?php 
namespace BmAdmin\Modules\LanguageAdmin\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class LanguageAdminController extends BaseController
{
    /**
     * Lấy danh sách tất cả đường dẫn thư mục lang (Core + tất cả Modules)
     */
    private function getLangBasePaths()
    {
        $paths = [
            'core' => base_path('bm-admin/src/Core/lang')
        ];

        $modulesDir = base_path('bm-admin/src/Modules');
        if (is_dir($modulesDir)) {
            $modules = glob($modulesDir . '/*', GLOB_ONLYDIR);
            foreach ($modules as $modPath) {
                $modName = basename($modPath);
                $paths[$modName] = $modPath . '/lang';
            }
        }

        return $paths;
    }

    public function index()
    {
        $languages = ['vi', 'en'];
        $langFiles = [];

        $allLangPaths = $this->getLangBasePaths();

        foreach ($languages as $lang) {
            foreach ($allLangPaths as $source => $basePath) {
                $dir = "{$basePath}/{$lang}";
                if (is_dir($dir)) {
                    $files = glob("{$dir}/*.php");
                    foreach ($files as $file) {
                        $filename = basename($file, '.php');
                        $langFiles[$lang][$filename] = [
                            'file' => $filename,
                            'source' => $source
                        ];
                    }
                }
            }
        }

        return view('languageadmin::index', compact('languages', 'langFiles'));
    }

    public function edit(Request $request)
    {
        $lang = $request->input('lang', 'vi');
        $file = $request->input('file', 'auth');
        abort_unless($this->isValidTarget($lang, $file), 404);

        $path = $this->findLangFilePath($lang, $file);

        if (!$path || !file_exists($path)) {
            abort(404, "Không tìm thấy file ngôn ngữ {$file}.php cho ngôn ngữ [{$lang}].");
        }

        $fileContent = file_get_contents($path);

        preg_match('#/\*\*.*?\*/#s', $fileContent, $matches);
        $headerComment = $matches[0] ?? '';

        $data = include $path;
        if (!is_array($data)) {
            $data = [];
        }

        $allLangPaths = $this->getLangBasePaths();
        $languages = ['vi', 'en'];
        $availableFiles = [];

        foreach ($allLangPaths as $basePath) {
            $dir = "{$basePath}/{$lang}";
            if (is_dir($dir)) {
                $files = glob("{$dir}/*.php");
                foreach ($files as $f) {
                    $availableFiles[] = basename($f, '.php');
                }
            }
        }
        $availableFiles = array_unique($availableFiles);

        return view('languageadmin::edit', compact(
            'lang', 
            'file', 
            'data', 
            'headerComment', 
            'languages', 
            'availableFiles'
        ));
    }

    /** Mã ngôn ngữ và tên file được ghép vào đường dẫn, nên không được có dấu chấm hay dấu gạch chéo */
    private function isValidTarget($lang, $file): bool
    {
        return is_string($lang) && preg_match('/\A[a-z]{2}\z/', $lang)
            && is_string($file) && preg_match('/\A[A-Za-z0-9_-]+\z/', $file);
    }

    public function save(Request $request)
    {
        $lang = $request->input('lang');
        $file = $request->input('file');
        $translations = $request->input('translations', []);
        abort_unless($this->isValidTarget($lang, $file) && is_array($translations), 422, 'Dữ liệu không hợp lệ.');

        // Chỉ giữ đúng khối ghi chú /** ... */, vì nội dung này được ghi vào file PHP
        preg_match('#\A\s*(/\*\*.*?\*/)#s', (string) $request->input('header_comment', ''), $headerMatch);
        $headerComment = $headerMatch[1] ?? '';

        $path = $this->findLangFilePath($lang, $file);

        if (!$path) {
            $path = base_path("bm-admin/src/Core/lang/{$lang}/{$file}.php");
        }

        $headerComment = preg_replace_callback(
            '/(@Date upgrade\s*:\s*)(\d{2}\/\d{2}\/\d{4})(.*)/i',
            function ($matches) {
                $today = date('d/m/Y');
                return $matches[1] . $today . $matches[3];
            },
            $headerComment
        );

        $export = "<?php\n\n" . trim($headerComment) . "\n\nreturn " . var_export($translations, true) . ";\n";

        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $result = @file_put_contents($path, $export);
        if ($result === false) {
            return back()->with('error', 'Không thể ghi file ngôn ngữ.');
        }

        return back()->with('success', 'Đã lưu thành công');
    }

    /**
     * Quét toàn bộ Controllers, Classes, Helpers, Views,... trong Core & Modules
     */
    public function sync(Request $request)
    {
        $baseSrcPath = base_path('bm-admin/src');

        /*
         * REGEX NÂNG CẤP:
         * 1. (?:__|trans): Bắt cả hàm __() và trans()
         * 2. (?:[a-zA-Z0-9_\-]+\:\:)?: Bắt được namespace như admin::, theme:: nếu có
         * 3. ([a-zA-Z0-9_\-]+): Bắt tên file dịch (ví dụ: post, auth, global)
         * 4. ([^\'"]+): Bắt key dịch bên trong dấu nháy
         * 5. Không bắt buộc phải có dấu ')' ngay đằng sau, giúp bắt tốt cả câu lệnh có truyền mảng tham số $replace
         */
        $pattern = '/(?:__|trans)\(\s*[\'"](?:[a-zA-Z0-9_\-]+\:\:)?([a-zA-Z0-9_\-]+)\.([^\'"]+)[\'"]/u';
        
        $keysFound = [];

        // Quét đệ quy toàn bộ thư mục bm-admin/src (bao gồm Controllers, Classes, Helpers, Views, Services...)
        if (is_dir($baseSrcPath)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($baseSrcPath, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $filename = $file->getFilename();
                    // Duyệt tất cả các file script PHP và View Blade
                    if (str_ends_with($filename, '.php') || str_ends_with($filename, '.blade.php')) {
                        $content = file_get_contents($file->getPathname());

                        if (preg_match_all($pattern, $content, $matches, PREG_SET_ORDER)) {
                            foreach ($matches as $match) {
                                $fileName = $match[1]; // Tên file lang (VD: post, auth, comment)
                                $keyName  = $match[2]; // Key ngôn ngữ

                                $keysFound[$fileName][$keyName] = true;
                            }
                        }
                    }
                }
            }
        }

        $languages = ['vi', 'en'];
        $countAdded = 0;
        $countDeleted = 0;

        foreach ($languages as $langCode) {
            $allLangPaths = $this->getLangBasePaths();

            // A. Cập nhật các file dịch hiện có ở Core & Modules
            foreach ($allLangPaths as $source => $baseLangPath) {
                $langDir = "{$baseLangPath}/{$langCode}";
                if (!is_dir($langDir)) {
                    continue;
                }

                $existingFiles = glob($langDir . '/*.php');
                foreach ($existingFiles as $filePath) {
                    $file = basename($filePath, '.php');

                    $fileContent = file_get_contents($filePath);
                    preg_match('#/\*\*.*?\*/#s', $fileContent, $headerMatches);
                    $headerComment = $headerMatches[0] ?? "/**\n * @Name: lang " . ucfirst($file) . "\n */";

                    $existingData = include $filePath;
                    if (!is_array($existingData)) {
                        $existingData = [];
                    }

                    $validKeysInCode = $keysFound[$file] ?? [];
                    $isUpdated = false;

                    // Xóa key thừa
                    foreach ($existingData as $key => $val) {
                        if (!isset($validKeysInCode[$key])) {
                            unset($existingData[$key]);
                            $isUpdated = true;
                            $countDeleted++;
                        }
                    }

                    // Thêm key mới tìm thấy trong Controllers/Classes/Views/Helpers
                    foreach ($validKeysInCode as $key => $dummy) {
                        if (!array_key_exists($key, $existingData)) {
                            $existingData[$key] = $key;
                            $isUpdated = true;
                            $countAdded++;
                        }
                    }

                    if ($isUpdated) {
                        $this->writeLangFile($filePath, $headerComment, $existingData);
                    }
                }
            }

            // B. Tự động tạo file lang mới ở Module tương ứng hoặc Core nếu xuất hiện file dịch mới
            foreach ($keysFound as $file => $keys) {
                $existingPath = $this->findLangFilePath($langCode, $file);

                if (!$existingPath) {
                    $targetModulePath = base_path("bm-admin/src/Modules/" . ucfirst($file) . "/lang/{$langCode}");
                    
                    if (is_dir(dirname($targetModulePath))) {
                        $saveDir = $targetModulePath;
                    } else {
                        $saveDir = base_path("bm-admin/src/Core/lang/{$langCode}");
                    }

                    if (!is_dir($saveDir)) {
                        mkdir($saveDir, 0777, true);
                    }

                    $filePath = "{$saveDir}/{$file}.php";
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

        return back()->with('success', "Đã đồng bộ thành công! (Thêm mới: {$countAdded} key | Xóa: {$countDeleted} key thừa)");
    }

    private function findLangFilePath($lang, $file)
    {
        $allPaths = $this->getLangBasePaths();

        foreach ($allPaths as $source => $basePath) {
            if ($source === 'core') continue;
            $filePath = "{$basePath}/{$lang}/{$file}.php";
            if (file_exists($filePath)) {
                return $filePath;
            }
        }

        $corePath = "{$allPaths['core']}/{$lang}/{$file}.php";
        if (file_exists($corePath)) {
            return $corePath;
        }

        return null;
    }

    private function writeLangFile($path, $headerComment, array $data)
    {
        $export = "<?php\n\n" . trim($headerComment) . "\n\nreturn " . var_export($data, true) . ";\n";
        file_put_contents($path, $export);
    }
}