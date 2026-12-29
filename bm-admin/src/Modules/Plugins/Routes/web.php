<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmAdmin\Core\Middleware\AuthMiddleware;
use BmAdmin\Modules\Plugins\Controllers\PluginsController;

Route::middleware(['web', AuthMiddleware::class])->group(function () {
    Route::get('/admin/plugin/{plugin}/details', [PluginsController::class, 'localDetails'])->name('plugin.details.local');
});