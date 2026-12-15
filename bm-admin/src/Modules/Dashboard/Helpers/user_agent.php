<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

if (!function_exists('get_agent')) {
    function get_agent($userAgent) {
        $agent = new \Jenssegers\Agent\Agent();
        $agent->setUserAgent($userAgent);
        return $agent;
    }
}

if (!function_exists('get_browser_full')) {
    function get_browser_full($userAgent) {
        $agent = get_agent($userAgent);
        $browserName = $agent->browser();
        $browserVersion = $agent->version($browserName);

        return $browserName . ' (' . $browserVersion . ')';
    }
}

if (!function_exists('get_os_device_full')) {
    function get_os_device_full($userAgent) {
        $agent = get_agent($userAgent);
        $osName = $agent->platform();
        $osVersion = $agent->version($osName);
        $device = $agent->device();

        // Lọc engine thay vì tên thiết bị
        if (preg_match('/webkit|gecko|trident/i', $device) || $device === '') {
            $device = $agent->isDesktop() ? 'Desktop' : 'Unknown';
        }

        return trim("$osName $osVersion ($device)");
    }
}

if (!function_exists('parse_user_agent')) {
    function parse_user_agent($userAgent): array {
        $agent = get_agent($userAgent);
        $browser = $agent->browser();
        
        return [
            'browser'          => $browser,
            'browser_version'  => $agent->version($browser),
            'platform'         => $agent->platform(),
        ];
    }
}

if (!function_exists('is_bot')) {
    function is_bot($userAgent = null): bool {
        // Nếu không truyền $userAgent thì tự lấy từ Request hiện tại
        $userAgent = $userAgent ?? request()->header('User-Agent');
        
        if (empty($userAgent)) {
            return true; // Request không có User-Agent thường là Bot/Script
        }

        $agent = get_agent($userAgent);
        
        return $agent->isRobot(); // Hàm sẵn có của Jenssegers/Agent để phát hiện Bot
    }
}