<?php
namespace BmAdmin\Modules\UpdateCore\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Support\Facades\Cache;

class UpdateCoreController extends BaseController
{
    public function index()
    {
        $currentVersion = get_core_version();

        // Lấy dữ liệu cập nhật đã được Cron Job lưu trong Cache
        $updateData = Cache::get('bm_core_update_data', null);

        return view('update-core::index', compact('currentVersion', 'updateData'));
    }
}