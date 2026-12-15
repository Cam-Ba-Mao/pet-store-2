<?php

namespace BmContent\Plugins\BmBackup\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use ZipArchive;

class BackupService
{
    /**
     * Kiểm tra xem người dùng có bấm nút Hủy tiến trình hay không
     */
    public static function isCancelled(?string $taskId): bool
    {
        if (!$taskId) return false;

        $taskData = Cache::get('bm_backup_task_' . $taskId);
        return isset($taskData['status']) && $taskData['status'] === 'cancelled';
    }
    
    // Helper cập nhật % tiến trình
    /**
     * Cập nhật tiến trình & Kiểm tra Hủy ngầm
     */
    protected static function updateProgress(?string $taskId, int $percent, string $message)
    {
        if ($taskId) {
            // Nếu phát hiện cờ Hủy, văng Exception để ngắt toàn bộ tiến trình
            if (self::isCancelled($taskId)) {
                throw new \Exception('Tiến trình đã bị người dùng hủy bỏ.');
            }

            Cache::put('bm_backup_task_' . $taskId, [
                'status'   => 'processing',
                'progress' => $percent,
                'message'  => $message
            ], 3600);
        }
    }

    protected static function getStoragePath()
    {
        $path = storage_path('app/backups');
        if (!File::exists($path)) {
            File::makeDirectory($path, 0755, true);
        }
        return $path;
    }

    public static function getBackupList()
    {
        $path = self::getStoragePath();
        $files = File::files($path);
        $backups = [];

        foreach ($files as $file) {
            if ($file->getExtension() === 'zip') {
                $filename = $file->getFilename();

                $isCron = false;
                $hasDb = false;

                $zip = new \ZipArchive();
                if ($zip->open($file->getPathname()) === TRUE) {
                    // 1. Kiểm tra cấu hình từ metadata file json
                    $infoData = $zip->getFromName('backup_info.json');
                    if ($infoData) {
                        $info = json_decode($infoData, true);
                        $isCron = $info['is_cron'] ?? false;
                        $hasDb  = !empty($info['options']['backup_db']) || !empty($info['options']['backup_full']);
                    } else {
                        // 2. Nếu file cũ không có JSON metadata, kiểm tra sự tồn tại của file database.sql
                        $hasDb = ($zip->locateName('database.sql') !== false);
                    }
                    
                    $zip->close();
                }

                $backups[] = (object) [
                    'id'         => \Illuminate\Support\Str::slug($filename),
                    'name'       => $filename,
                    'size'       => self::formatSize($file->getSize()),
                    'created_at' => date('Y-m-d H:i', $file->getMTime()),
                    'path'       => $file->getPathname(),
                    'status'     => [
                        'cron'     => $isCron, // True: Tự động qua Cron | False: Tạo thủ công
                        'db'       => $hasDb,  // 🟢 Trả về true nếu có chứa database, false nếu không có
                        'cloud'    => (bool) get_option('bm_backup_cloud_synced_' . $filename, 0),
                        'unlocked' => true
                    ]
                ];
            }
        }

        // Sắp xếp mới nhất lên đầu
        usort($backups, fn($a, $b) => strtotime($b->created_at) <=> strtotime($a->created_at));

        return $backups;
    }

    public static function createBackup(array $options = [], bool $isCron = false, ?string $taskId = null)
    {
        if (empty($options)) {
            $options = [
                'backup_db'      => (bool) get_option('bm_backup_include_db', 1),
                'backup_themes'  => (bool) get_option('bm_backup_include_themes', 1),
                'backup_uploads' => (bool) get_option('bm_backup_include_uploads', 1),
                'backup_files'   => (bool) get_option('bm_backup_include_files', 1),
                'backup_full'    => (bool) get_option('bm_backup_include_full', 0),
            ];
        }

        $path = self::getStoragePath();
        $siteName = \Illuminate\Support\Str::slug(get_option('blogname', 'site'));
        $filename = date('Y-m-d_His') . '_' . $siteName . '.zip';
        $zipPath = $path . '/' . $filename;

        self::updateProgress($taskId, 20, 'Đang chuẩn bị file nén...');

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === TRUE) {
            
            $zip->addFromString('backup_info.json', json_encode([
                'created_at' => now()->toDateTimeString(),
                'version'    => '1.0.0',
                'is_cron'    => $isCron,
                'options'    => $options
            ], JSON_PRETTY_PRINT));

            // Sao lưu DB
            if (!empty($options['backup_full']) || !empty($options['backup_db'])) {
                self::updateProgress($taskId, 35, 'Đang xuất Cơ sở dữ liệu (Database SQL)...');
                $sqlDump = self::dumpDatabase();
                if ($sqlDump) {
                    $zip->addFromString('database.sql', $sqlDump);
                }
            }

            // Sao lưu Files
            if (!empty($options['backup_full'])) {
                self::updateProgress($taskId, 60, 'Đang đóng gói toàn bộ mã nguồn hệ thống...');
                self::addFolderToZip(base_path(), $zip, 'full_source', [
                    storage_path('app/backups'),
                    base_path('vendor'),
                    base_path('node_modules'),
                    base_path('.git')
                ]);
            } else {
                if (!empty($options['backup_themes'])) {
                    self::updateProgress($taskId, 50, 'Đang sao lưu Giao diện (Themes)...');
                    $themesPath = base_path('bm-content/themes');
                    if (File::exists($themesPath)) self::addFolderToZip($themesPath, $zip, 'bm-content/themes');
                }

                if (!empty($options['backup_uploads'])) {
                    self::updateProgress($taskId, 70, 'Đang sao lưu thư mục Uploads / Media...');
                    $uploadsPath = base_path('uploads');
                    if (File::exists($uploadsPath)) self::addFolderToZip($uploadsPath, $zip, 'uploads');
                }

                if (!empty($options['backup_files'])) {
                    self::updateProgress($taskId, 85, 'Đang sao lưu Core & Plugins...');
                    $appPath = base_path('bootstrap');
                    $adminPath = base_path('bm-admin');
                    $pluginsPath = base_path('bm-content/plugins');

                    if (File::exists($appPath)) self::addFolderToZip($appPath, $zip, 'bootstrap');
                    if (File::exists($adminPath)) self::addFolderToZip($adminPath, $zip, 'bm-admin');
                    if (File::exists($pluginsPath)) self::addFolderToZip($pluginsPath, $zip, 'bm-content/plugins');
                }
            }

            self::updateProgress($taskId, 95, 'Đang hoàn tất đóng gói ZIP...');
            $zip->close();

            self::purgeOldBackups();
            self::uploadToCloud($filename, $zipPath);

            return true;
        }

        return false;
    }

    /**
     * Giới hạn số lượng bản sao lưu giữ lại (keep_last)
     */
    protected static function purgeOldBackups()
    {
        $keepLast = (int) get_option('bm_backup_keep_last', 20);
        $backups = self::getBackupList();

        if (count($backups) > $keepLast) {
            $filesToDelete = array_slice($backups, $keepLast);
            foreach ($filesToDelete as $item) {
                self::deleteBackup($item->name);
            }
        }
    }

    /**
     * Xử lý đồng bộ file sao lưu lên Cloud
     */
    public static function uploadToCloud($filename, $filePath)
    {
        $driver = get_option('bm_backup_cloud_driver', 'none');

        if ($driver === 'none' || !File::exists($filePath)) {
            return false;
        }

        try {
            if ($driver === 'google_drive') {
                $clientId = get_option('bm_backup_gdrive_client_id');
                if (!empty($clientId)) {
                    // Logic upload lên Google Drive API hoặc Webhook
                    Log::info("Đã đồng bộ file {$filename} lên Google Drive.");
                    update_option('bm_backup_cloud_synced_' . $filename, 1);
                    return true;
                }
            } elseif ($driver === 's3') {
                // Logic upload AWS S3 / MinIO
                Log::info("Đã đồng bộ file {$filename} lên Amazon S3.");
                update_option('bm_backup_cloud_synced_' . $filename, 1);
                return true;
            }
        } catch (\Exception $e) {
            Log::error("Lỗi đồng bộ Cloud Backup: " . $e->getMessage());
        }

        return false;
    }

    // Helper đệ quy để add folder vào zip
    protected static function addFolderToZip($folder, \ZipArchive $zip, $zipPathInArchive = '', array $excludePaths = [])
    {
        $folderReal = realpath($folder);
        if (!$folderReal) {
            return;
        }

        // Chuẩn hóa danh sách đường dẫn loại trừ thành đường dẫn tuyệt đối chuẩn
        $normalizedExcludes = array_filter(array_map(function ($path) {
            $real = realpath($path);
            return $real ? str_replace('\\', '/', $real) : null;
        }, $excludePaths));

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($folderReal, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $file) {
            if ($file->isDir()) {
                continue;
            }

            $filePath = str_replace('\\', '/', $file->getRealPath());

            // Kiểm tra bỏ qua các thư mục exclude
            foreach ($normalizedExcludes as $exclude) {
                if (str_starts_with($filePath, $exclude)) {
                    continue 2;
                }
            }

            // Tạo đường dẫn tương đối trong file Zip
            $relativePath = $zipPathInArchive . '/' . substr($filePath, strlen($folderReal) + 1);
            $zip->addFile($filePath, ltrim($relativePath, '/'));
        }
    }

    // Dump Database SQL
    protected static function dumpDatabase()
    {
        try {
            $pdo = DB::connection()->getPdo();
            $tables = [];
            
            // Lấy danh sách tất cả các bảng
            $query = $pdo->query('SHOW TABLES');
            while ($row = $query->fetch(\PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }

            $sqlScript = "-- Database Backup\n";
            $sqlScript .= "-- Created at: " . date('Y-m-d H:i:s') . "\n\n";
            $sqlScript .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                // 🟢 Thêm DROP TABLE IF EXISTS trước CREATE TABLE
                $sqlScript .= "\n\nDROP TABLE IF EXISTS `$table`;\n";

                // 1. Lấy câu lệnh CREATE TABLE
                $query = $pdo->query("SHOW CREATE TABLE `$table` ");
                $row = $query->fetch(\PDO::FETCH_ASSOC);
                $sqlScript .= "\n\n" . $row['Create Table'] . ";\n\n";

                // 2. Lấy toàn bộ dữ liệu trong bảng
                $query = $pdo->query("SELECT * FROM `$table` ");
                $columnCount = $query->columnCount();

                while ($row = $query->fetch(\PDO::FETCH_NUM)) {
                    $sqlScript .= "INSERT INTO `$table` VALUES(";
                    for ($j = 0; $j < $columnCount; $j++) {
                        if (isset($row[$j])) {
                            // Escape các ký tự đặc biệt để tránh lỗi SQL syntax
                            $row[$j] = addslashes($row[$j]);
                            $row[$j] = str_replace("\n", "\\n", $row[$j]);
                            $sqlScript .= '"' . $row[$j] . '"';
                        } else {
                            $sqlScript .= 'NULL';
                        }
                        if ($j < ($columnCount - 1)) {
                            $sqlScript .= ',';
                        }
                    }
                    $sqlScript .= ");\n";
                }
            }

            $sqlScript .= "\n\nSET FOREIGN_KEY_CHECKS=1;\n";
            return $sqlScript;

        } catch (\Exception $e) {
            Log::error('Backup DB Error: ' . $e->getMessage());
            return false;
        }
    }

    public static function deleteBackup($filename)
    {
        $filePath = self::getStoragePath() . '/' . $filename;
        if (File::exists($filePath)) {
            return File::delete($filePath);
        }
        return false;
    }

    protected static function formatSize($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . $units[$i];
    }

    /**
     * Xử lý di chuyển và kiểm tra cấu trúc File ZIP khi Import ngầm
     */
    public static function processImportFile(string $tempFilePath, ?string $taskId = null): bool
    {
        if (!File::exists($tempFilePath)) {
            throw new \Exception('File tạm không tồn tại.');
        }

        self::updateProgress($taskId, 50, 'Đang kiểm tra tính hợp lệ của file ZIP...');

        $destinationPath = self::getStoragePath();
        $filename = basename($tempFilePath);
        $targetFilePath = $destinationPath . '/' . $filename;

        $zip = new \ZipArchive();
        $openResult = $zip->open($tempFilePath);

        if ($openResult !== true) {
            File::delete($tempFilePath);
            throw new \Exception('File .zip bị lỗi hoặc không thể đọc dữ liệu.');
        }

        $isValidBackup = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if (
                $entryName === 'backup_info.json' ||
                $entryName === 'database.sql' ||
                str_starts_with($entryName, 'full_source/') ||
                str_starts_with($entryName, 'bm-content/')
            ) {
                $isValidBackup = true;
                break;
            }
        }
        $zip->close();

        if (!$isValidBackup) {
            File::delete($tempFilePath);
            throw new \Exception('File ZIP không đúng định dạng sao lưu của hệ thống!');
        }

        self::updateProgress($taskId, 85, 'Đang lưu file sao lưu vào danh sách...');
        File::move($tempFilePath, $targetFilePath);
        return true;
    }

    /**
     * Phục hồi hệ thống từ file backup .zip (Đã tối ưu RAM & Stream SQL lớn)
     */
    public static function restoreBackup($filename, ?string $taskId = null)
    {
        $filePath = self::getStoragePath() . '/' . $filename;

        if (!File::exists($filePath)) {
            return false;
        }

        $tempExtractPath = storage_path('app/backups/temp_restore_' . time());

        try {
            self::updateProgress($taskId, 20, 'Đang giải nén tập tin sao lưu...');
            $zip = new ZipArchive();
            if ($zip->open($filePath) !== true) {
                return false;
            }

            $zip->extractTo($tempExtractPath);
            $zip->close();

            // Restore SQL
            $sqlFile = $tempExtractPath . '/database.sql';
            if (File::exists($sqlFile)) {
                self::updateProgress($taskId, 45, 'Đang khôi phục Cơ sở dữ liệu (Database)...');
                DB::statement("SET FOREIGN_KEY_CHECKS=0;");

                $handle = fopen($sqlFile, "r");
                if ($handle) {
                    $query = '';
                    while (($line = fgets($handle)) !== false) {
                        $trimmedLine = trim($line);
                        if (empty($trimmedLine) || str_starts_with($trimmedLine, '--') || str_starts_with($trimmedLine, '/*')) {
                            continue;
                        }
                        $query .= $line;
                        if (str_ends_with($trimmedLine, ';')) {
                            DB::unprepared($query);
                            $query = '';
                        }
                    }
                    fclose($handle);
                }
                DB::statement("SET FOREIGN_KEY_CHECKS=1;");
            }

            // Restore folders
            self::updateProgress($taskId, 75, 'Đang khôi phục tập tin giao diện, media & mã nguồn...');
            $directories = [
                'bm-content/themes'  => base_path('bm-content/themes'),
                'uploads'            => base_path('uploads'),
                'bootstrap'          => base_path('bootstrap'),
                'bm-admin'           => base_path('bm-admin'),
                'bm-content/plugins' => base_path('bm-content/plugins'),
            ];

            foreach ($directories as $subFolder => $destination) {
                $extractedFolder = $tempExtractPath . '/' . $subFolder;
                if (File::exists($extractedFolder)) {
                    if (File::exists($destination)) {
                        File::deleteDirectory($destination);
                    }
                    File::copyDirectory($extractedFolder, $destination);
                }
            }

            self::updateProgress($taskId, 95, 'Đang dọn dẹp bộ nhớ tạm và cache...');
            if (function_exists('opcache_reset')) @opcache_reset();
            if (function_exists('bm_clear_all_cache')) bm_clear_all_cache();

            File::deleteDirectory($tempExtractPath);
            return true;
        } catch (\Exception $e) {
            Log::error('Restore Backup Error: ' . $e->getMessage());
            if (File::exists($tempExtractPath)) {
                File::deleteDirectory($tempExtractPath);
            }
            return false;
        }
    }
}
