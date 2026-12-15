<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BmSEO\Controllers\SEOController;
use BmContent\Plugins\BmSEO\Controllers\SitemapController;
use BmContent\Plugins\BmSEO\Controllers\RedirectController;
use BmContent\Plugins\BmSEO\Controllers\SchemaController;
use BmContent\Plugins\BmSEO\Controllers\NotFoundLogController;

Route::match(['GET', 'POST'], 'bm-seo', [SEOController::class, 'index']);
Route::match(['GET', 'POST'], 'bm-seo/robots', [SEOController::class, 'robots']);
Route::match(['GET', 'POST'], 'bm-seo/schema', [SchemaController::class, 'index']);
Route::match(['GET', 'POST'], 'bm-seo/sitemap', [SitemapController::class, 'index']);

// Redirects
Route::match(['GET', 'POST'], 'bm-seo/redirects', [RedirectController::class, 'index']);
Route::get('bm-seo/redirects/create', [RedirectController::class, 'create']);
Route::post('bm-seo/redirects/store', [RedirectController::class, 'store']);
Route::get('bm-seo/redirects/edit/{id}', [RedirectController::class, 'edit']);
Route::post('bm-seo/redirects/update/{id}', [RedirectController::class, 'update']);
Route::delete('bm-seo/redirects/delete/{id}', [RedirectController::class, 'delete']);

// Log 404 Routes
Route::match(['GET', 'POST'], 'bm-seo/logs-404', [NotFoundLogController::class, 'index']);
Route::delete('bm-seo/logs-404/delete/{id}', [NotFoundLogController::class, 'delete']);
Route::post('bm-seo/logs-404/clear', [NotFoundLogController::class, 'clear']);
Route::post('bm-seo/logs-404/convert/{id}', [NotFoundLogController::class, 'convertToRedirect']);