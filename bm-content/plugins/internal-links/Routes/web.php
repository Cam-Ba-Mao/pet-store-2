<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
use Illuminate\Support\Facades\Route;
use BmContent\Plugins\InternalLinks\Controllers\InternalLinksController;
use BmContent\Plugins\InternalLinks\Controllers\InternalLinksSettingController;

Route::match(['GET', 'POST'], 'internal-links', [InternalLinksController::class, 'index']);
Route::match(['GET', 'POST'], 'internal-links/create', [InternalLinksController::class, 'create']);
Route::match(['GET', 'POST'], 'internal-links/edit/{id}', [InternalLinksController::class, 'edit']);
Route::match(['GET', 'POST'], 'internal-links/delete/{id}', [InternalLinksController::class, 'delete']);
Route::match(['GET', 'POST'], 'internal-links/setting', [InternalLinksSettingController::class, 'index']);