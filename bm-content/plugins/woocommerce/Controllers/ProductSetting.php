<?php
namespace BmContent\Plugins\Woocommerce\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Carbon\Carbon;
use BmContent\Plugins\Woocommerce\Models\ProductModel;
use BmContent\Plugins\Woocommerce\Models\ProductImageModel;
use BmContent\Plugins\Woocommerce\Models\ProductVariationModel;
use BmContent\Plugins\Woocommerce\Models\ProductVariationValueModel;
use BmContent\Plugins\Woocommerce\Models\ProductAttributeModel;
use BmContent\Plugins\Woocommerce\Models\ProductAttributeValueModel;
use BmContent\Plugins\Woocommerce\Models\ProductCategoryModel;
use BmAdmin\Modules\User\Models\BmUser;

class ProductSetting extends BaseController
{
    public function index(Request $request)
    {
        $productCategory = ProductCategoryModel::withCount('products')->withCount('children')->get();
        $productPerPage = get_option('product_per_page', 2);
        $productCategoryBase = get_option('product_category_base', '');
        $productBase = get_option('product_slug', '');
        $productFolderUpload = get_option('product_folder_upload', 'none');
        $productPicNoPhoto = get_option('product_pic_nophoto');
        $productfUpload = get_folder_upload();

        if ($request->isMethod('post')) {
            $settings = $request->input();
            $settings = array_diff_key($settings, array('_token' => true, 'submitted' => true));
            
            // Cập nhật các option
            foreach ($settings as $key => $value) {            
                update_option($key, $value);
            }

            return redirect()->back()->with('success', 'Cập nhật thành công!');
        }
        
        return view('woocommerce::product-setting', 
            compact(
                'productCategory', 
                'productPerPage', 
                'productCategoryBase', 
                'productBase', 
                'productFolderUpload', 
                'productPicNoPhoto', 
                'productfUpload'
            ));
    }
}
