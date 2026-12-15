<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BMCrawl\Controllers\BMCrawlController;

Route::get('/bm-crawl', [BMCrawlController::class, 'index']);
Route::post('/bm-crawl/execute', [BMCrawlController::class, 'executeCrawl'])->name('crawl.execute');
Route::post('/crawl-preview', [BMCrawlController::class, 'previewCrawl'])->name('crawl.preview');