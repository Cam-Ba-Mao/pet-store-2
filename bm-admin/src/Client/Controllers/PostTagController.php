<?php
namespace BmAdmin\Client\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Client\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\Post\Models\TagModel;

class PostTagController extends BaseController
{
    function __construct() {
        parent::__construct();
    }

    public function show($slug)
    {
        $tag = TagModel::where('slug', $slug)->firstOrFail();

        if (function_exists('get_translation')) {
            $currentTranslation = get_translation($tag->id, 'post_tag');
            if ($currentTranslation && $currentTranslation->lang !== app()->getLocale()) {
                abort(404);
            }
        }

        $this->data = $tag;
        $templatePath = get_template_directory(). "tag.php";
        $data = $tag->toArray();
        
        // Tag archive
        config([
            'is_tag' => true,
            'current_tag_id' => $tag->id,
            'queried_object' => $tag,
        ]);
        return $this->render_php_view($templatePath, $data);
    }
}
