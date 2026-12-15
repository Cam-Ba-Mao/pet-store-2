<?php
namespace BmContent\Plugins\Woocommerce\Client\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Client\Controllers\BaseController;
use Illuminate\Http\Request;
use BmContent\Plugins\Woocommerce\Models\ProductModel;

class ProductController extends BaseController
{
    function __construct() {
        parent::__construct();
    }

    public function show($slug)
    {
        $query = ProductModel::with('categories')->where('slug', $slug);

        if (request()->has('preview') && session()->has('user_id')) {
            // Cho phép xem mọi trạng thái nếu có preview và đăng nhập
        } else {
            // Chỉ lấy sản phẩm đã publish
            $query->where('status', 'publish');
        }

        $product = $query->first();
        
        if (!$product) {
            abort(404);
        }

        $this->data = $product;

        // 🔥 THAY ĐỔI TẠI ĐÂY: Dùng hàm định vị template (Theme override -> Fallback Plugin)
        $templatePath = woocommerce_locate_template('single-product');
        // dd($templatePath);

        if (!$templatePath || !file_exists($templatePath)) {
            abort(500, 'Missing single product template');
        }

        // Product as singular
        // Lưu ý is_singular('product') đọc config 'is_singular_product'
        config([
            'is_singular_product' => true,
            'current_product_id'  => $product->id,
            'queried_object'      => $product,
        ]);

        if (function_exists('do_action')) {
            do_action('bm_enqueue_scripts');
        }

        return self::render_php_view($templatePath, [
            'product' => $product
        ]);
    }
}
