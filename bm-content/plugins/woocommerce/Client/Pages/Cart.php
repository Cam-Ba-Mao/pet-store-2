<?php
namespace BmContent\Plugins\Woocommerce\Client\Pages;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class Cart
{
    public static function init()
    {
        add_action('bm_content_cart_page', [self::class, 'contentCart']);
        add_action('bm_enqueue_scripts', [self::class, 'enqueueAssets']);
    }

    public static function enqueueAssets()
    {
        if (is_page_template('page-templates/cart')) {
            config(['bm_no_cache' => true]); // giỏ hàng riêng của từng khách
            bm_enqueue_style('cart-sections', plugin_url('woocommerce/html/dist/css/pages/cart-sections.min.css'), true);
            bm_enqueue_style('cart', plugin_url('woocommerce/html/dist/css/pages/cart.min.css'), true);
            bm_enqueue_style('checkout-success', plugin_url('woocommerce/html/dist/css/pages/checkout-success.min.css'), true);
            bm_enqueue_script('cart', plugin_url('woocommerce/html/dist/js/pages/cart.min.js'), true);
        }
    }

    /**
     * Cart
     */
    public static function contentCart($id)
    {
        $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();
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
        // get_template_part('template-parts/cart/breadcrumb', $data);
        woocommerce_get_template('cart/content', $data);
    }
}