<?php
namespace BmContent\Plugins\Woocommerce\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmContent\Plugins\Woocommerce\Models\ProductCategoryModel;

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
        $shippingFee = bm_cart()->shippingFee();

        if ($request->isMethod('post')) {
            $settings = $request->input();
            $settings = array_diff_key($settings, array('_token' => true, 'submitted' => true));
            
            $settings['shipping_fee'] = format_price($request->input('shipping_fee'));

            // Email nhận đơn hàng, bỏ khoảng trắng thừa và báo nếu có email sai
            $emails = array_filter(array_map('trim', explode(',', (string) $request->input('order_notify_email'))));
            foreach ($emails as $email) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return redirect()->back()->withInput()->with('error', 'Email nhận đơn hàng không hợp lệ: ' . $email);
                }
            }
            $settings['order_notify_email'] = implode(', ', $emails);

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
                'productfUpload',
                'shippingFee'
            ));
    }
}
