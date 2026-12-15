<?php
namespace BmContent\Plugins\Woocommerce\Client\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Client\Controllers\BaseController;
use Illuminate\Http\Request;
use BmContent\Plugins\Woocommerce\Models\ProductCategoryModel;

class ProductCategoryController extends BaseController
{
    function __construct() {
        parent::__construct();
    }

    public function show($slug)
    {
        $category = ProductCategoryModel::where('slug', $slug)->firstOrFail();
        // Category archive
        config([
            'is_product_category' => true,
            'current_product_category_id' => $category->id,
            'queried_object' => $category,
        ]);

        $this->data = $category;
        
        // 🔥 THAY ĐỔI TẠI ĐÂY: Dùng hàm định vị template cho archive/category
        $templatePath = woocommerce_locate_template('product-category');

        if (!$templatePath || !file_exists($templatePath)) {
            abort(500, 'Missing product category template');
        }

        if (function_exists('do_action')) {
            do_action('bm_enqueue_scripts');
        }

        $data = $category->toArray();
        return self::render_php_view($templatePath, [
            'category' => $data
        ]);
    }
}