<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BmRelease\Controllers\ServerController;

// Tên có đuôi .php vì các website đang chạy gọi đúng những địa chỉ này. .htaccess ở gốc phải cho chúng đi qua
Route::match(['GET', 'POST'], 'core/check-core-update.php', [ServerController::class, 'core']);
Route::match(['GET', 'POST'], 'plugins/check-update.php', [ServerController::class, 'updates']);
Route::get('plugins/info.php', [ServerController::class, 'info']);
Route::get('packages/{file}', [ServerController::class, 'package'])->where('file', '[A-Za-z0-9._-]+\.zip');
Route::get('images/{file}', [ServerController::class, 'image'])->where('file', '[A-Za-z0-9_-]+\.png');
