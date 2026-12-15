<?php
namespace BmAdmin\Client\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Client\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\Seo\Models\SeoModel;
class SearchController extends BaseController
{
    function __construct() {
        parent::__construct();
    }

    public function index(Request $request)
    {
        config(['is_search' => true]);
        $this->search_query = $request -> s;
        $templatePath = get_template_directory(). "search.php";
        return $this->render_php_view($templatePath);
    }
}