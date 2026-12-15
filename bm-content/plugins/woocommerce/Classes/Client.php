<?php
namespace BmContent\Plugins\Woocommerce\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class Client
{   
    public static function init() {
        \BmContent\Plugins\Woocommerce\Client\Pages\Single::init();
        \BmContent\Plugins\Woocommerce\Client\Pages\Archive::init();
        \BmContent\Plugins\Woocommerce\Client\Pages\Cart::init();

        add_filter('bm_page_template_path', function ($templatePath, $template, $page) {
            // Khớp theo tên template chọn trong Admin (ví dụ: 'page-templates/cart' hoặc 'cart')
            $normalizedTemplate = ltrim(str_replace('.php', '', $template), '/');

            if (in_array($normalizedTemplate, ['page-templates/cart', 'cart'], true)) {
                $pluginCartTemplate = plugin_path('woocommerce/Client/page-templates/cart.php');
                if (file_exists($pluginCartTemplate)) {
                    return $pluginCartTemplate;
                }
            }

            if (in_array($normalizedTemplate, ['page-templates/shop'], true)) {
                $pluginCartTemplate = plugin_path('woocommerce/Client/page-templates/shop.php');
                if (file_exists($pluginCartTemplate)) {
                    return $pluginCartTemplate;
                }
            }

            return $templatePath;
        }, 10, 3);
    }
}
