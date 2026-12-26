<?php
/**
 * Template Name: Checkout Success Page 
 */

add_action('head_styles', function() {
    bm_enqueue_style('checkout-success', get_template_directory_uri() . '/html/dist/css/pages/checkout-success.min.css', true);
}, 20);

add_action('footer_scripts', function() {
    bm_enqueue_script('cart-js', get_template_directory_uri() . '/html/dist/js/pages/checkout-success.min.js', true);
}, 20);

add_action('bm_content_page_checkout-success', function ($id) {
    $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();
    $data = array_merge($data, get_fields($id) ?? []);

    $pageCheckOutID = get_page_id_by_template('page-templates/checkout-success');
    $linkCheckoutSuccess = $pageCheckOutID ? get_page_link($pageCheckOutID) : '';

    $paymentMethod = \BmAdmin\Modules\PaymentMethod\Models\PaymentMethodModel::where('code', 'vnpay')->first();
    $vnp_HashSecret = $paymentMethod->settings['vnp_HashSecret'] ?? '';

    // Nếu VNPay trả callback
    if (isset($_GET['vnp_SecureHash'])) {
        $inputData = [];
        foreach ($_GET as $key => $value) {
            if (substr($key, 0, 4) == "vnp_") {
                $inputData[$key] = $value;
            }
        }

        $vnp_SecureHash = $inputData['vnp_SecureHash'];
        unset($inputData['vnp_SecureHash']);
        ksort($inputData);

        $hashDataArr = [];
        foreach ($inputData as $key => $value) {
            $hashDataArr[] = urlencode($key) . "=" . urlencode($value);
        }
        $hashData = implode('&', $hashDataArr);
        $secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);

        $orderCode = $inputData['vnp_TxnRef'] ?? '';

        if ($secureHash === $vnp_SecureHash && $orderCode) {
            if ($inputData['vnp_ResponseCode'] == '00') {
                $data['message'] = 'Thanh toán thành công';
                $data['order_code'] = $orderCode;
                bm_cart()->clear();
                \BmContent\Plugins\Woocommerce\Models\OrderModel::where('order_code', $orderCode)
                    ->update(['status' => 'processing']);
                get_template_part('template-parts/checkout-success/content', ['page' => $data]);
            } else {
                $data['message'] = 'Thanh toán thất bại';
                bm_cart()->clear();
                \BmContent\Plugins\Woocommerce\Models\OrderModel::where('order_code', $orderCode)
                    ->update(['status' => 'failed']);
                get_template_part('template-parts/checkout-success/content', ['page' => $data]);
            }
        } else {
            echo `<div class="bm-admin-notice notice-error">
                    <div class="bm-admin-notice__content">Dữ liệu không hợp lệ hoặc bị thay đổi trong quá trình thanh toán.</div>
                    <button class="notice-dismiss" type="button"></button>
                </div>`;
        }
    }

    // Nếu có order_code => hiển thị trang thành công
    if (isset($_GET['order_code'])) {
        $data['order_code'] = $_GET['order_code'];
        get_template_part('template-parts/checkout-success/content', ['page' => $data]);
    }
});

get_header();
    do_action('bm_content_page_checkout-success', $id);
get_footer();