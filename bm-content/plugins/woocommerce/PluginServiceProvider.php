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

        // VNPay gọi vào đây để báo kết quả thanh toán, không cần session và CSRF
        Route::get('vnpay-ipn', [\BmContent\Plugins\Woocommerce\Services\VnpayService::class, 'ipn']);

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

            // CSS/JS chung của cửa hàng, chỉ nạp ở trang của cửa hàng.
            // Theme đặt giỏ hàng hoặc sản phẩm ở trang khác thì bật bằng:
            // add_filter('woocommerce_load_assets', fn () => true);
            add_action('bm_head', function () {
                $isShop = is_singular('product') || is_product_category();
                foreach (['shop', 'cart', 'checkout', 'checkout-success'] as $template) {
                    $isShop = $isShop || is_page_template('page-templates/' . $template);
                }

                if (!apply_filters('woocommerce_load_assets', $isShop)) {
                    return;
                }

                // Độ ưu tiên 5: đứng trước CSS/JS của theme và của từng trang
                $dist = 'woocommerce/html/dist/';
                bm_enqueue_style('swiper', plugin_url($dist . 'css/swiper-bundle.min.css'), true, [], 5);
                bm_enqueue_style('lib', plugin_url($dist . 'css/bm-lib.min.css'), true, [], 5);
                // Màu, chữ, nút, ô nhập. Theme có sẵn các phần này thì tắt bằng filter woocommerce_load_base
                if (apply_filters('woocommerce_load_base', true)) {
                    bm_enqueue_style('woocommerce-main', plugin_url($dist . 'css/main.min.css'), true, [], 5);
                }
                bm_enqueue_style('woocommerce-shop', plugin_url($dist . 'css/pages/shop.min.css'), true, [], 7);
                bm_enqueue_script('swiper', plugin_url($dist . 'js/swiper-bundle.min.js'), true, [], 5);
                bm_enqueue_script('lib', plugin_url($dist . 'js/bm-lib.min.js'), true, [], 5);
                bm_enqueue_script('woocommerce-main', plugin_url($dist . 'js/main.min.js'), true, [], 5);
            }, 5);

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
