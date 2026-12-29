<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BmRelease\Controllers\ReleaseController;

Route::get('/', [ReleaseController::class, 'index']);
Route::post('build', [ReleaseController::class, 'build']);
Route::post('export', [ReleaseController::class, 'export']);
Route::post('check', [ReleaseController::class, 'check']);
Route::get('{id}/download', [ReleaseController::class, 'download']);
Route::post('{id}/publish', [ReleaseController::class, 'publish']);
Route::post('{id}/withdraw', [ReleaseController::class, 'withdraw']);
Route::post('{id}/delete', [ReleaseController::class, 'delete']);
