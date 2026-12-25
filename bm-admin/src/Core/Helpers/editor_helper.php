<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

if (!function_exists('admin_editors')) {
    /**
     * Các trình soạn thảo dùng được trong admin: mã => [tên, các file script, các file css].
     * Cách khởi tạo từng loại nằm ở html/src/components/Editor/editor.js.
     */
    function admin_editors(): array
    {
        return [
            'tinymce' => [
                'label'   => 'TinyMCE',
                'scripts' => ['html/dist/editors/tinymce/tinymce.min.js'],
                'styles'  => [],
            ],
            'ckeditor' => [
                'label'   => 'CKEditor',
                'scripts' => [
                    'html/dist/editors/ckeditor5/vi.umd.js',
                    'html/dist/editors/ckeditor5/ckeditor5.umd.js',
                ],
                'styles'  => ['html/dist/editors/ckeditor5/ckeditor5.css'],
            ],
        ];
    }
}

if (!function_exists('admin_editor')) {
    /**
     * Trình soạn thảo đang chọn trong Cài đặt > Tổng quan.
     */
    function admin_editor(): string
    {
        $editor = get_option('admin_editor', 'tinymce');

        return is_string($editor) && isset(admin_editors()[$editor]) ? $editor : 'tinymce';
    }
}

if (!function_exists('enqueue_admin_editor')) {
    /**
     * Nạp file của trình soạn thảo đang chọn. $type: 'styles' hoặc 'scripts'.
     */
    function enqueue_admin_editor(string $type): void
    {
        $enqueue = $type === 'styles' ? 'bm_enqueue_style' : 'bm_enqueue_script';

        foreach (admin_editors()[admin_editor()][$type] as $i => $file) {
            $enqueue(admin_editor() . ($i ? "-$i" : ''), bm_admin_directory_uri($file), true);
        }
    }
}
