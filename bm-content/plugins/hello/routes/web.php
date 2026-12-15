<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
use Illuminate\Support\Facades\Route;
use BmContent\Plugins\Hello\Controllers\HelloController;

Route::get('/hello', [HelloController::class, 'index']);
