<?php
$targetDirs = [
    __DIR__ . '/bm-admin/src',
    __DIR__ . '/bm-content/plugins'
];

$guardCode = "\n\nif (!defined('LARAVEL_START')) {\n    http_response_code(403);\n    exit('403 Forbidden');\n}";
$count = 0;

foreach ($targetDirs as $dir) {
    if (!is_dir($dir)) continue;

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));

    foreach ($files as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') continue;

        $filePath = $file->getPathname();

        # BỔ SUNG: Bỏ qua hoàn toàn thư mục vendor và node_modules
        if (str_contains($filePath, '/vendor/') || str_contains($filePath, '/node_modules/')) {
            continue;
        }

        $filename = $file->getFilename();
        
        # Bỏ qua file blade view và index.php
        if (str_ends_with($filename, '.blade.php') || $filename === 'index.php') continue;

        $content = file_get_contents($filePath);

        # 1. Dọn sạch Guard cũ
        $content = preg_replace('/\n\s*if\s*\(!defined\(\'LARAVEL_START\'\)\)\s*\{[^\}]+\}/s', '', $content);
        $content = preg_replace("/(\r?\n){3,}/", "\n\n", $content);

        # 2. Chèn Guard vào đúng vị trí
        if (preg_match('/^\s*<\?php\s*declare\([^)]+\);/i', $content, $matches)) {
            $dec = $matches[0];
            $newContent = str_replace($dec, $dec . $guardCode, $content);
        } elseif (preg_match('/^\s*namespace\s+[^;]+;/m', $content, $matches)) {
            $ns = $matches[0];
            $newContent = str_replace($ns, $ns . $guardCode, $content);
        } else {
            $newContent = preg_replace('/^\s*<\?php/i', "<?php" . $guardCode, $content, 1);
        }

        file_put_contents($filePath, $newContent);
        echo "Đã bảo vệ: " . $filename . "\n";
        $count++;
    }
}

echo "=== Hoàn thành! Đã xử lý {$count} file. ===\n";