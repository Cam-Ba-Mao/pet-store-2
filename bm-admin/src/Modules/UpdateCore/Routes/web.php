<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmAdmin\Modules\Plugins\Controllers\PluginsController;

Route::middleware('web')->group(function () {
    Route::get('/admin/plugin/{plugin}/details', [PluginsController::class, 'localDetails'])->name('plugin.details.local');
    Route::get('/plugins/action/upgrade', [PluginsController::class, 'upgrade'])->name('admin.plugins.upgrade');
});