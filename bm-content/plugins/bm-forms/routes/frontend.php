<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BMForms\Controllers\FormFrontendController;

Route::post('/bmforms/submit/{id}', [FormFrontendController::class, 'submit'])->name('bmforms.submit');
Route::post('/bmforms/upload/{form_id}', [FormFrontendController::class, 'upload'])->name('bmforms.upload');
