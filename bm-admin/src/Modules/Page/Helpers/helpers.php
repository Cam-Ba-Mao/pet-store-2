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

        $templates = collect($phpFiles)->mapWithKeys(function ($file) use ($themeDir) {
            $filePath = realpath($file);

            $relative = \Illuminate\Support\Str::after(
                $filePath,
                $themeDir . DIRECTORY_SEPARATOR
            );

            $relative = str_replace(['\\', '.php'], ['/', ''], $relative);

            $contents = file_get_contents($file);

            if (preg_match('/Template Name:\s*(.+)/i', $contents, $matches)) {
                $label = trim($matches[1]);
                return [$relative => $label];
            }

            return [];
        });

        // Bắn hook cho plugin/theme thêm hoặc chỉnh sửa danh sách page template trong Admin
        $filtered = apply_filters('bm_available_page_templates', $templates->all(), $themeDir);

        return collect(is_array($filtered) ? $filtered : $templates->all());
    }
}
