<?php
namespace BmAdmin\Client\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Client\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\Post\Models\PostCategoryModel;

class PostCategoryController extends BaseController
{
    function __construct() {
        parent::__construct();
    }

    public function show($slug)
    {
        $category = PostCategoryModel::where('slug', $slug)->firstOrFail();

        $currentRouteLang = app()->getLocale();
        $isValidLang = apply_filters('validate_object_language', true, $category->id, 'post_category', $currentRouteLang);

        if (!$isValidLang) {
            abort(404);
        }

        $this->data = $category;
        $templatePath = get_template_directory(). "category.php";
        $data = $category->toArray();
        
        // Category archive
        config([
            'is_category' => true,
            'current_category_id' => $category->id,
            'queried_object' => $category,
        ]);
        return $this->render_php_view($templatePath, $data);
    }
}
