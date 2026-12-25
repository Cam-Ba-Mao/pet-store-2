<?php
namespace BmContent\Plugins\BmLang\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;

/** Sửa các file dịch của theme: lang/{ngôn ngữ}/{file}.php */
class TranslateController extends BaseController
{
    public function edit(Request $request)
    {
        $filesByLang = $this->langFiles();
        $languages   = array_keys($filesByLang);

        $lang           = $request->input('lang', $languages[0] ?? 'vi');
        $availableFiles = $filesByLang[$lang] ?? [];
        abort_if(!$availableFiles, 404, 'Không tìm thấy file ngôn ngữ.');

        $file = $request->input('file');
        $file = in_array($file, $availableFiles, true) ? $file : $availableFiles[0];

        [$headerComment, $data] = $this->read($this->path($lang, $file));

        return view('bm-lang::translate.edit', compact('lang', 'file', 'data', 'headerComment', 'languages', 'availableFiles'));
    }

    public function save(Request $request)
    {
        $lang = $request->input('lang');
        $file = $request->input('file');

        if (!in_array($file, $this->langFiles()[$lang] ?? [], true)) {
            return back()->with('error', 'Không tìm thấy file ngôn ngữ.');
        }

        // Phần chú thích lấy từ file gốc, không nhận từ trình duyệt vì nó được ghi thẳng thành code PHP
        $path     = $this->path($lang, $file);
        [$header] = $this->read($path);
        $header   = preg_replace('/(@Date upgrade\s*:\s*)\d{2}\/\d{2}\/\d{4}/i', '${1}' . date('d/m/Y'), $header);

        if (!$this->write($path, $header, (array) $request->input('translations', []))) {
            return back()->with('error', 'Không thể ghi file ngôn ngữ.');
        }

        return redirect(admin_url('bm-lang/translate', 'edit', ['lang' => $lang, 'file' => $file]))->with('success', 'Đã lưu thành công!');
    }

    /** Quét __('theme::file.Key') trong theme: thêm key mới và XÓA key không còn dùng */
    public function sync()
    {
        $keysFound = $this->scanThemeKeys();
        $added = $deleted = 0;

        foreach ($this->langFiles() as $lang => $files) {
            foreach (array_unique([...$files, ...array_keys($keysFound)]) as $file) {
                $path = $this->path($lang, $file);
                [$header, $data] = is_file($path)
                    ? $this->read($path)
                    : ["/**\n * @Name: lang " . ucfirst($file) . "\n */", []];

                $used    = $keysFound[$file] ?? [];
                $missing = array_diff_key($used, $data);
                $unused  = array_diff_key($data, $used);

                if ($missing || $unused) {
                    $this->write($path, $header, array_diff_key($data, $unused) + $missing);
                    $added   += count($missing);
                    $deleted += count($unused);
                }
            }
        }

        return back()->with('success', "Đã đồng bộ thành công! (Thêm mới: {$added} key | Đã xóa: {$deleted} key thừa)");
    }

    /** [ngôn ngữ => [tên file]] */
    private function langFiles(): array
    {
        $result = [];

        foreach (glob(get_template_directory() . 'lang/*', GLOB_ONLYDIR) as $dir) {
            $result[basename($dir)] = array_map(fn ($path) => basename($path, '.php'), glob($dir . '/*.php'));
        }

        return $result;
    }

    /** [file => [key => key]] */
    private function scanThemeKeys(): array
    {
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(get_template_directory(), \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            preg_match_all('/__\(\s*[\'"]theme::([a-zA-Z0-9_\-]+)\.([^\'"]+)[\'"]\s*\)/u', file_get_contents($file->getPathname()), $matches, PREG_SET_ORDER);

            foreach ($matches as [, $name, $key]) {
                $found[$name][$key] = $key;
            }
        }

        return $found;
    }

    private function path(string $lang, string $file): string
    {
        return get_template_directory() . "lang/{$lang}/{$file}.php";
    }

    /** @return array{0: string, 1: array} [chú thích đầu file, dữ liệu] */
    private function read(string $path): array
    {
        preg_match('#/\*\*.*?\*/#s', file_get_contents($path), $matches);
        $data = include $path;

        return [$matches[0] ?? '', is_array($data) ? $data : []];
    }

    private function write(string $path, string $header, array $data): bool
    {
        return @file_put_contents($path, "<?php\n\n" . trim($header) . "\n\nreturn " . var_export($data, true) . ";\n") !== false;
    }
}
