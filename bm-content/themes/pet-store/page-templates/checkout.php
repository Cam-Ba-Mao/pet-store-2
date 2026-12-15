<?php
/**
 * Template Name: Checkout Page 
 */
// Kiểm tra giỏ hàng trước
$summary = bm_cart()->getCartSummary();
$pageID = get_page_id_by_template('page-templates/cart');
$link = $pageID ? get_page_link($pageID) : '/';

if (empty($summary['items']) || $summary['total_quantity'] <= 0) {
    bm_redirect($link);
}

add_action('head_styles', function() {
    bm_enqueue_style('checkout', get_template_directory_uri() . '/html/dist/css/pages/checkout.min.css', true);
    bm_enqueue_style('cart', get_template_directory_uri() . '/html/dist/css/pages/cart.min.css', true);
}, 20);

add_action('footer_scripts', function() {
    bm_enqueue_script('cart-js', get_template_directory_uri() . '/html/dist/js/pages/cart.min.js', true);
    bm_enqueue_script('checkout-js', get_template_directory_uri() . '/html/dist/js/pages/checkout.min.js', true);
}, 20);

add_action('bm_content_page_checkout', function ($id) {
    $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();;
    if (empty($data)) {
        $data = [];
    }
    $dataACF = get_fields($id);
    if (empty($dataACF)) {
        $dataACF = [];
    }
    $data = array_merge($data, $dataACF);

    $paymentMethods = \BmAdmin\Modules\PaymentMethod\Models\PaymentMethodModel::query()
        ->where('enabled', 1)
        ->orderBy('sort_order')
        ->get()
        ->toArray();
    $data['payment_methods'] = $paymentMethods;
    $summary = bm_cart()->getCartSummary();
    $data['products'] = $summary;
    $check = \BmAdmin\Core\Services\BmAuth::check();

    if (!$check) {
        $data['user'] = null;
        $linkLogin = get_page_link(get_page_id_by_template('page-templates/login'));
        bm_flash('error', 'Vui lòng đăng nhập để tiếp tục thanh toán.');
        bm_redirect($linkLogin);
    } else {
        $user = \BmAdmin\Core\Services\BmAuth::user();
        $userMeta = get_user_meta(session('user_id'));
        $data['user'] = array_merge($user->toArray(), $userMeta);
    }
    
    get_template_part('template-parts/checkout/content', $data);
});
    
get_header();
    do_action('bm_content_page_checkout', $id);
get_footer();