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
            bm_enqueue_style('cart', plugin_url('woocommerce/html/dist/css/pages/cart.min.css'), true);
            bm_enqueue_script('cart', plugin_url('woocommerce/html/dist/js/pages/cart.min.js'), true);
        }
    }

    /**
     * Cart
     */
    public static function contentCart($id)
    {
        $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();
        $data = array_merge($data, get_fields($id) ?: []);
        $data['products'] = bm_cart()->getCartSummary();

        woocommerce_get_template('cart/content', $data);
    }
}