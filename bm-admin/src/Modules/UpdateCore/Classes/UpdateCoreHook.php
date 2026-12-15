<?php
namespace BmAdmin\Modules\UpdateCore\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use ZipArchive;

class UpdateCoreHook {
    
    public static function init() {  
        // Ajax cập nhật core khi bấm nút
        add_action('bm_ajax_update_core', [self::class, 'updateCore']);
    }

    public static function updateCore(Request $request)
    {
        $packageUrl = $request->input('package_url');

        if (empty($packageUrl)) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy gói cập nhật.'], 400);
        }

        $tempZipPath = storage_path('app/temp_core_update.zip');
        $extractPath = base_path('temp_core_extract');
        $adminTargetDir = base_path('bm-admin');

        try {
            // 1. Tải gói ZIP cập nhật về máy
            $fileContent = @file_get_contents($packageUrl);
            if (!$fileContent) {
                return response()->json(['success' => false, 'message' => 'Không thể tải gói cập nhật từ nguồn.'], 400);
            }
            file_put_contents($tempZipPath, $fileContent);

            // 2. Giải nén vào thư mục tạm
            $zip = new ZipArchive();
            if ($zip->open($tempZipPath) === TRUE) {
                if (!is_dir($extractPath)) {
                    @mkdir($extractPath, 0755, true);
                }
                $zip->extractTo($extractPath);
                $zip->close();
            } else {
                @unlink($tempZipPath);
                return response()->json(['success' => false, 'message' => 'Không thể mở file ZIP cập nhật.'], 500);
            }

            // 3. Tìm thư mục chứa mã nguồn core trong file giải nén
            $sourceDir = $extractPath;
            if (is_dir($extractPath . '/bm-admin')) {
                $sourceDir = $extractPath . '/bm-admin';
            } else {
                $subDirs = glob($extractPath . '/*', GLOB_ONLYDIR);
                if (!empty($subDirs) && is_dir($subDirs[0] . '/bm-admin')) {
                    $sourceDir = $subDirs[0] . '/bm-admin';
                } elseif (!empty($subDirs) && is_dir($subDirs[0] . '/src')) {
                    $sourceDir = $subDirs[0];
                }
            }

            // 4. Xóa thư mục bm-admin cũ để sạch các file đã bị xóa ở bản mới
            if (is_dir($adminTargetDir)) {
                self::deleteDirectory($adminTargetDir);
            }

            // 5. Tiến hành copy mã nguồn mới vào bm-admin
            self::copyDirectory($sourceDir, $adminTargetDir);

            // 6. Dọn dẹp các file tạm
            @unlink($tempZipPath);
            self::deleteDirectory($extractPath);

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật Core hệ thống thành công!'
            ]);
        } catch (\Exception $e) {
            @unlink($tempZipPath);
            if (is_dir($extractPath)) {
                self::deleteDirectory($extractPath);
            }
            return response()->json(['success' => false, 'message' => 'Lỗi cập nhật: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Ghi đè toàn bộ file/thư mục từ nguồn sang đích
     */
    private static function copyDirectory(string $src, string $dst): void
    {
        $dir = opendir($src);
        if (!is_dir($dst)) {
            @mkdir($dst, 0755, true);
        }

        while (($file = readdir($dir)) !== false) {
            if ($file !== '.' && $file !== '..') {
                $srcPath = $src . '/' . $file;
                $dstPath = $dst . '/' . $file;

                if (is_dir($srcPath)) {
                    self::copyDirectory($srcPath, $dstPath);
                } else {
                    copy($srcPath, $dstPath);
                }
            }
        }
        closedir($dir);
    }

    /**
     * Xóa đệ quy toàn bộ thư mục
     */
    private static function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) return;

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? self::deleteDirectory($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}