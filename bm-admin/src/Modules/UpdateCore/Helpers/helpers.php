<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

if (!function_exists('get_core_version')) {
    function get_core_version(): string
    {
        $versionFile = base_path('bm-admin/version.json');
        if (file_exists($versionFile)) {
            $data = json_decode(file_get_contents($versionFile), true);
            return $data['version'] ?? '1.0.0';
        }
        return '1.0.0';
    }
}