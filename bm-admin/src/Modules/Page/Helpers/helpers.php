<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

if (!function_exists('bm_get_all_php_files_in_theme')) {
    function bm_get_all_php_files_in_theme()
    {
        $directory = get_template_directory();
        $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

        $phpFiles = [];

        foreach ($rii as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $phpFiles[] = $file->getPathname();
            }
        }

        return $phpFiles;
    }
}

if (!function_exists('bm_get_available_templates')) {
    function bm_get_available_templates(): \Illuminate\Support\Collection
    {
        $phpFiles = bm_get_all_php_files_in_theme();
        $themeDir = realpath(get_template_directory());

        return collect($phpFiles)->mapWithKeys(function ($file) use ($themeDir) {

            $filePath = realpath($file);

            // 👉 luôn ra relative path: template-parts/xxx/yyy
            $relative = \Illuminate\Support\Str::after(
                $filePath,
                $themeDir . DIRECTORY_SEPARATOR
            );

            $relative = str_replace(['\\', '.php'], ['/', ''], $relative);

            $contents = file_get_contents($file);

            // Chỉ lấy file có Template Name
            if (preg_match('/Template Name:\s*(.+)/i', $contents, $matches)) {
                $label = trim($matches[1]);
                return [$relative => $label];
            }

            return [];
        });
    }
}
