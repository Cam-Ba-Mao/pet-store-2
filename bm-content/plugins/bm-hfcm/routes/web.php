<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BMHFCM\Controllers\BMHFCMController;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'POST'], 'bm-hfcm', [BMHFCMController::class, 'index']);
// Route::get('bm-hfcm', [BMHFCMController::class, 'index']);
Route::get('bm-hfcm/create', [BMHFCMController::class, 'create']);
Route::post('bm-hfcm/store', [BMHFCMController::class, 'store']);
Route::get('bm-hfcm/edit/{id}', [BMHFCMController::class, 'edit']);
Route::post('bm-hfcm/update/{id}', [BMHFCMController::class, 'update']);
Route::delete('bm-hfcm/delete/{id}', [BMHFCMController::class, 'delete']);
