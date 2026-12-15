<?php
namespace BmContent\Plugins\Hello\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Support\Facades\DB; // Import DB Facade
use Illuminate\Http\Request;

class HelloController extends BaseController
{
    public function index()
    {
        return view('hello::index');
    }
}
