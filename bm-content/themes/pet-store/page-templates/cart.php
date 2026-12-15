<?php
/**
 * Template Name: Cart Page
 */

add_action('head_styles', function() {
    bm_enqueue_style('checkout-success', get_template_directory_uri() . '/html/dist/css/pages/checkout-success.min.css', true);
    bm_enqueue_style('cart', get_template_directory_uri() . '/html/dist/css/pages/cart.min.css', true);
}, 20);

add_action('footer_scripts', function() {
    bm_enqueue_script('cart-js', get_template_directory_uri() . '/html/dist/js/pages/cart.min.js', true);
}, 20);
add_action('bm_content_page_cart', function ($id) {
    $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();;
    if (empty($data)) {
        $data = [];
    }
    $dataACF = get_fields($id);
    if (empty($dataACF)) {
        $dataACF = [];
    }
    $data = array_merge($data, $dataACF);

    $summary = bm_cart()->getCartSummary();
    $data['products'] = $summary;
    // dd($data);
    // get_template_part('template-parts/cart/breadcrumb', $data);
    get_template_part('template-parts/cart/content', $data);
});
    
get_header();
    do_action('bm_content_page_cart', $id);
get_footer();
