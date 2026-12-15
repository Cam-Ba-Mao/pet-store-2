<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BmToc\Controllers\TocController;

Route::match(['GET', 'POST'], 'options/bm-toc', [TocController::class, 'index']);
