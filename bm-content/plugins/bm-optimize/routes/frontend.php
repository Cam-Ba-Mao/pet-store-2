<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BmOptimize\Controllers\SystemController;

Route::get('system/clear-cache', [SystemController::class, 'handleClearCache'])
    ->name('admin.system.clear_cache');
