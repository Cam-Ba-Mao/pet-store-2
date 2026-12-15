<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

    // bm-content/plugins/bm-forms/routes/web.php
    use BmContent\Plugins\BMForms\Controllers\BmformsController;
    use BmContent\Plugins\BMForms\Controllers\FormEntryController;
    use BmContent\Plugins\BMForms\Controllers\GoogleConnectController;
    use BmContent\Plugins\BMForms\Controllers\SettingsController;
    use Illuminate\Support\Facades\Route;
    
    Route::match(['GET', 'POST'], 'bm-forms', [BmformsController::class, 'index']);
    Route::get('bm-forms/create', [BmformsController::class, 'create']);
    Route::post('bm-forms/store', [BmformsController::class, 'store']);
    Route::get('bm-forms/edit/{id}', [BmformsController::class, 'edit']);
    Route::post('bm-forms/update/{id}', [BmformsController::class, 'update']);
    Route::delete('bm-forms/delete/{id}', [BmformsController::class, 'delete']);

    // Google Sheet OAuth
    Route::get('bm-forms/googlesheet/connect', [GoogleConnectController::class, 'connect']);
    Route::get('bm-forms/googlesheet/callback', [GoogleConnectController::class, 'callback']);
    Route::get('bm-forms/googlesheet/disconnect', [GoogleConnectController::class, 'disconnect']);

    Route::match(['GET', 'POST'],'bm-forms/settings', [SettingsController::class, 'settings']);

    // Entries
    Route::match(['GET', 'POST'], 'bm-forms/entries/{formId}', [FormEntryController::class, 'entriesByForm']);
    Route::get('bm-forms/entries/edit/{id}', [FormEntryController::class, 'editEntry']);
    Route::post('bm-forms/entries/update/{id}', [FormEntryController::class, 'updateEntry']);
    Route::delete('bm-forms/entries/delete/{id}', [FormEntryController::class, 'deleteEntry']);

    Route::post('/bm-forms/render-field', function() {
        $index = request('index');
        $type = request('type');

        $field = ['type' => $type];

        return view('bm-forms::admin.component._field-card', [
            'field' => $field,
            'index' => $index,
            'is_child' => false
        ])->render();
    });
