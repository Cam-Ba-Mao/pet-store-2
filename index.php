<?php

// ==========================================
// PHP SECURITY GUARD FOR NGINX / ROOT SETUP
// ==========================================
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);

// 1. Chặn file ẩn bắt đầu bằng dấu chấm (.env, .git, .htaccess...)
if (preg_match('/^\/\./', $requestUri) || preg_match('/\/\./', $requestUri)) {
    http_response_code(403);
    exit('403 Forbidden');
}

// 2. Chặn truy cập trực tiếp các folder Core của Laravel
$forbiddenDirs = ['app', 'bootstrap', 'config', 'database', 'routes', 'storage', 'vendor', 'tests', 'src', 'ssl'];
foreach ($forbiddenDirs as $dir) {
    if (preg_match('#^/' . $dir . '(/|$)#i', $requestUri) || preg_match('#/src(/|$)#i', $requestUri)) {
        http_response_code(403);
        exit('403 Forbidden');
    }
}

// 3. Chặn tải các file nhạy cảm
$forbiddenFiles = ['composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'yarn.lock', 'phpunit.xml', 'artisan', 'version.json'];
if (in_array(strtolower(basename($requestUri)), $forbiddenFiles)) {
    http_response_code(403);
    exit('403 Forbidden');
}

// 4. Chặn Directory Traversal (../)
if (strpos($requestUri, '../') !== false || strpos($requestUri, '..\\') !== false) {
    http_response_code(403);
    exit('403 Forbidden');
}

// 5. Chặn truy cập trực tiếp file .php khác (ngoại trừ index.php và filemanager)
if (
    preg_match('/\.php$/i', $requestUri) && 
    !preg_match('/^\/index\.php$/i', $requestUri) && 
    !preg_match('#^/bm-admin/filemanager/#i', $requestUri) &&
    // Địa chỉ của máy chủ cập nhật, do plugin bm-release trả lời
    !preg_match('#^/bm-cms/(core/check-core-update|plugins/check-update|plugins/info)\.php$#i', $requestUri)
) {
    http_response_code(403);
    exit('403 Forbidden');
}

// 6. Bổ sung Security Headers
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// ==========================================

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
