<?php
namespace BmContent\Plugins\Woocommerce;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use BmContent\Plugins\Woocommerce\Middleware\CheckPermission;
use BmAdmin\Core\Middleware\{
    AuthMiddleware,
    SetAdminLocaleMiddleware,
};

class PluginServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $pluginName = strtolower(basename(__DIR__));

        // Load route file
        Route::middleware(['web', AuthMiddleware::class, CheckPermission::class, SetAdminLocaleMiddleware::class])
            ->prefix('bm-admin')
            ->group(__DIR__ . '/routes/web.php');

        $this->loadTranslationsFrom(__DIR__ . '/lang', $pluginName);
        // Load views (sử dụng namespace "hello::")
        $this->loadViewsFrom(__DIR__ . '/views', $pluginName);

        // Load migrations
        // $this->loadMigrationsFrom(__DIR__ . '/migrations');

        \BmContent\Plugins\Woocommerce\Classes\CreateDB::init();

        app()->booted(function () use ($pluginName) {
            // Khởi tạo Client được composer load tự động
            \BmContent\Plugins\Woocommerce\Classes\Client::init();

            // 🎯 Đăng ký hook Sitemap của WooCommerce
            \BmContent\Plugins\Woocommerce\Classes\SitemapHook::init();

            // Cho phép thêm sản phẩm, danh mục sản phẩm vào menu (Giao diện → Menus)
            add_filter('menu_item_types', function ($types) {
                return $types + [
                    'product' => [
                        'label' => 'Sản phẩm', 'plural' => 'Sản phẩm',
                        'model' => \BmContent\Plugins\Woocommerce\Models\ProductModel::class,
                        'status' => true, 'hierarchical' => false, 'translate' => 'product',
                        'link' => fn ($item, $lang) => get_permalink($item, 'product'),
                    ],
                    'product_category' => [
                        'label' => 'Danh mục sản phẩm', 'plural' => 'Danh mục sản phẩm',
                        'model' => \BmContent\Plugins\Woocommerce\Models\ProductCategoryModel::class,
                        'status' => false, 'hierarchical' => true, 'translate' => 'product_category',
                        'link' => fn ($item, $lang) => url(bm_apply_lang_prefix(
                            (get_option('product_category_base') ?: 'product-category') . '/' . $item->slug,
                            $lang
                        )) . '/',
                    ],
                ];
            });

            if(!is_admin()) {
                bm_enqueue_style('swiper',  plugin_url('woocommerce/html/dist/css/swiper-bundle.min.css'), true);
                bm_enqueue_script('swiper', plugin_url('woocommerce/html/dist/js/swiper-bundle.min.js'), true);
                bm_enqueue_style('lib',  plugin_url('woocommerce/html/dist/css/bm-lib.min.css'), true);
                bm_enqueue_script('lib', plugin_url('woocommerce/html/dist/js/bm-lib.min.js'), true);
                bm_enqueue_style('woocommerce-main',  plugin_url('woocommerce/html/dist/css/main.min.css'), true);
                bm_enqueue_script('woocommerce-main', plugin_url('woocommerce/html/dist/js/main.min.js'), true);
            }

            if (is_admin()) {
                // 🔹 Init admin
                \BmContent\Plugins\Woocommerce\Classes\Admin::init();

                add_filter('bm_available_page_templates', function ($templates) {
                    $wooTemplates = [
                        'page-templates/shop'             => 'Shop',
                        'page-templates/cart'             => 'Cart',
                        'page-templates/checkout'         => 'Checkout',
                        'page-templates/checkout-success' => 'Checkout Success',
                    ];

                    foreach ($wooTemplates as $key => $label) {
                        // Chỉ thêm nếu chưa có trong theme (hoặc ghi đè tùy ý)
                        if (!array_key_exists($key, $templates)) {
                            $templates[$key] = $label;
                        }
                    }

                    return $templates;
                }, 10, 1);
                
                // 🔹 Only load hook when needed (performance)
                // if(SCREEN_ID === 'product') {
                //     \BmContent\Plugins\Woocommerce\Classes\ProductTableHook::init();
                // }
                // if(SCREEN_ID === 'product_category') {
                //     \BmContent\Plugins\Woocommerce\Classes\ProductCategoryTableHook::init();
                // }
                // if(SCREEN_ID === 'product_attributes') {
                //     \BmContent\Plugins\Woocommerce\Classes\ProductAttributesHook::init();
                // }
                // if(SCREEN_ID === 'product_attributes_value') {
                //     \BmContent\Plugins\Woocommerce\Classes\ProductAttributeValueHook::init();
                // }
                // if(SCREEN_ID === 'coupon') {
                //     \BmContent\Plugins\Woocommerce\Classes\CouponTableHook::init();
                // }
                // if(SCREEN_ID === 'payment-method') {
                //     \BmContent\Plugins\Woocommerce\Classes\PaymentMethodTableHook::init();
                // }
                // if(SCREEN_ID === 'order') {
                //     \BmContent\Plugins\Woocommerce\Classes\OrderTableHook::init();
                // }
            }  
        });
    }

    public function register()
    {
        $vendor = __DIR__ . '/vendor/autoload.php';
        if (file_exists($vendor)) {
            require_once $vendor;
        }

        // Load helper
        require_once __DIR__.'/Helper/helpers.php'; 
        require_once __DIR__.'/Helper/product_helper.php'; 
        require_once __DIR__.'/Helper/hook_client.php'; 
    }
}
