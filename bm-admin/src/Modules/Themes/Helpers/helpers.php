<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

if (!function_exists('theme_path')) {
    function theme_path($theme = null) {
        return base_path('bm-content/themes/' . $theme);
    }
}