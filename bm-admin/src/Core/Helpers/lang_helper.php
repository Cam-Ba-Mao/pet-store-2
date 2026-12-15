<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

// Language Helper
if (!function_exists('admin_locale')) {
    function admin_locale()
    {
        return session('admin_locale') ?? get_option('bm_lang_admin') ?? config('app.locale');
    }
}