<?php
namespace BmAdmin\Modules\Media\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Modules\Media\Classes\MediaUsage;
use Illuminate\Http\Request;

class MediaController extends BaseController
{
    public function index()
    {
        return view('media::index');
    }

    /** Nơi đang dùng các file, cho hộp thoại xóa của FileManager: bm-admin/media/usage?paths[]=post/a.webp */
    public function usage(Request $request)
    {
        // user_can() chỉ đọc bảng phân quyền, quản trị viên không có trong đó
        abort_unless(session('user_role') === 'administrator' || user_can('media', 'index'), 403);

        $paths = array_filter((array) $request->query('paths'), fn ($path) => is_string($path) && trim($path, '/') !== '');

        return response()->json(['usage' => (object) MediaUsage::find(array_slice(array_values($paths), 0, 50))]);
    }
}
