<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BmBackup\Controllers\BackupController;

Route::match(['GET', 'POST'], 'bm-backup', [BackupController::class, 'index']);
Route::get('bm-backup/settings', [BackupController::class, 'settings']);
Route::post('bm-backup/settings', [BackupController::class, 'saveSettings']);

Route::get('bm-backup/create', [BackupController::class, 'create']);
Route::post('bm-backup/store', [BackupController::class, 'store']);

Route::post('bm-backup/async-store', [BackupController::class, 'asyncStore']);
Route::post('bm-backup/async-restore', [BackupController::class, 'asyncRestore']);
Route::get('bm-backup/check-status', [BackupController::class, 'checkStatus']);
Route::post('bm-backup/cancel-task', [BackupController::class, 'cancelTask']);

Route::get('bm-backup/download/{file}', [BackupController::class, 'download']);
Route::post('bm-backup/restore/{file}', [BackupController::class, 'restore']);
Route::delete('bm-backup/delete/{file}', [BackupController::class, 'destroy']);
Route::post('bm-backup/import', [BackupController::class, 'import']);