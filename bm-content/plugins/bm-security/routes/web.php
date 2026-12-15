<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BmSecurity\Controllers\SecurityController;

// Quản lý Security
Route::match(['GET', 'POST'], 'bm-security', [SecurityController::class, 'index']);
Route::match(['GET', 'POST'], 'bm-security/blocked-ips', [SecurityController::class, 'blockedIps']);

Route::delete('bm-security/logs/delete/{id}', [SecurityController::class, 'deleteLog']);
Route::post('bm-security/logs/clear', [SecurityController::class, 'clearLogs']);

Route::delete('bm-security/unblock/{id}', [SecurityController::class, 'unblockIp']);
Route::post('bm-security/block-manual', [SecurityController::class, 'blockManual']);

// Bổ sung Route Cấu hình
Route::get('bm-security/settings', [SecurityController::class, 'settings']);
Route::post('bm-security/settings', [SecurityController::class, 'saveSettings']);