<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmLang\Controllers\LangController;
use BmContent\Plugins\BmLang\Controllers\TranslateController;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'POST'], 'bm-lang', [LangController::class, 'index']);
Route::post('bm-lang/store', [LangController::class, 'store']);
Route::get('bm-lang/edit/{id}', [LangController::class, 'edit']);
Route::post('bm-lang/update/{id}', [LangController::class, 'update']);
Route::delete('bm-lang/delete/{id}', [LangController::class, 'delete']);

Route::match(['GET', 'POST'], 'bm-lang/setting', [LangController::class, 'setting']);
Route::match(['GET', 'POST'], 'bm-lang/install', [LangController::class, 'install']);
Route::get('bm-lang/unassigned/{type}', [LangController::class, 'unassigned']);

Route::get('bm-lang/check-duplicates', [LangController::class, 'checkDuplicates']);
Route::post('bm-lang/fix-duplicates', [LangController::class, 'fixDuplicates']);

// Translate
Route::get('bm-lang/translate', [TranslateController::class, 'index']);
Route::get('bm-lang/translate/edit', [TranslateController::class, 'edit']);
Route::post('bm-lang/translate/save', [TranslateController::class, 'save']);
Route::post('bm-lang/translate/sync', [TranslateController::class, 'sync']);