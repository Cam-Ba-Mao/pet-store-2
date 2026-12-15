<?php
namespace BmAdmin\Modules\Media\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;

class MediaController extends BaseController
{
    public function index()
    {
        return view('media::index');
    }
}
    