<?php
namespace BmContent\Plugins\Woocommerce\Client\Pages;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\Woocommerce\Models\OrderModel;
use BmContent\Plugins\Woocommerce\Services\OrderService;
use BmContent\Plugins\Woocommerce\Services\VnpayService;

class Checkout
{
    public static function init()
    {
        add_action('bm_content_checkout_page', [self::class, 'guardEmptyCart'], 5);
        add_action('bm_content_checkout_page', [self::class, 'contentCheckout'], 10);
        add_action('bm_content_checkout_success_page', [self::class, 'contentCheckoutSuccess'], 10);
        add_action('bm_enqueue_scripts', [self::class, 'enqueueAssets']);
    }

    public static function guardEmptyCart($id = null)
    {
        $summary = bm_cart()->getCartSummary();

        if (empty($summary['items']) || ($summary['total_quantity'] ?? 0) <= 0) {
            $cartUrl = woocommerce_page_url('cart');
            $currentUrl = url()->current();

            if ($cartUrl && rtrim($currentUrl, '/') !== rtrim($cartUrl, '/')) {
                bm_redirect($cartUrl);
                exit;
            }
        }
    }

    public static function enqueueAssets()
    {
        if (is_page_template('page-templates/checkout')) {
            config(['bm_no_cache' => true]);
            bm_enqueue_style('checkout-sections', plugin_url('woocommerce/html/dist/css/pages/checkout-sections.min.css'), true);
            bm_enqueue_style('checkout', plugin_url('woocommerce/html/dist/css/pages/checkout.min.css'), true);
            bm_enqueue_script('checkout', plugin_url('woocommerce/html/dist/js/pages/checkout.min.js'), true);
            bm_enqueue_style('cart', plugin_url('woocommerce/html/dist/css/pages/cart.min.css'), true);
            bm_enqueue_script('cart', plugin_url('woocommerce/html/dist/js/pages/cart.min.js'), true);
        }

        if (is_page_template('page-templates/checkout-success')) {
            config(['bm_no_cache' => true]);
            bm_enqueue_style('checkout-success', plugin_url('woocommerce/html/dist/css/pages/checkout-success.min.css'), true);
            bm_enqueue_script('checkout-success', plugin_url('woocommerce/html/dist/js/pages/checkout-success.min.js'), true);
            bm_enqueue_script('cart', plugin_url('woocommerce/html/dist/js/pages/cart.min.js'), true);
        }
    }

    public static function contentCheckout($id)
    {
        $check = \BmAdmin\Core\Services\BmAuth::check();

        if (!$check) {
            $linkLogin = woocommerce_page_url('login');
            $currentUrl = url()->current();

            bm_flash('error', 'Vui lòng đăng nhập để tiếp tục thanh toán.');

            if ($linkLogin && rtrim($currentUrl, '/') !== rtrim($linkLogin, '/')) {
                bm_redirect($linkLogin);
                exit;
            }
            return;
        }

        $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();
        if (empty($data)) {
            $data = [];
        }

        $dataACF = get_fields($id);
        if (empty($dataACF)) {
            $dataACF = [];
        }
        $data = array_merge($data, $dataACF);

        $paymentMethods = \BmContent\Plugins\Woocommerce\Models\PaymentMethodModel::query()
            ->where('enabled', 1)
            ->orderBy('sort_order')
            ->get()
            ->toArray();
        $data['payment_methods'] = $paymentMethods;

        $summary = bm_cart()->getCartSummary();
        $data['products'] = $summary;

        $user = \BmAdmin\Core\Services\BmAuth::user();
        $userMeta = get_user_meta(session('user_id'));
        $data['user'] = array_merge($user ? $user->toArray() : [], is_array($userMeta) ? $userMeta : []);

        woocommerce_get_template('checkout/content', $data);
    }

    public static function contentCheckoutSuccess($id)
    {
        $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();
        $data = array_merge($data, get_fields($id) ?: []);
        $data['shopUrl'] = woocommerce_page_url('shop');
        $data['success'] = false;

        // $_GET giữ nguyên giá trị VNPay gửi về để kiểm tra chữ ký
        if (isset($_GET['vnp_SecureHash'])) {
            [$order, $paid] = VnpayService::handleReturn($_GET);

            if (!$order) {
                $data['title']   = 'Không xác nhận được thanh toán';
                $data['message'] = 'Dữ liệu không hợp lệ hoặc bị thay đổi trong quá trình thanh toán.';
            } elseif ($paid) {
                $data['success'] = true;
                $data['title']   = 'Thanh toán thành công!';
                $data['message'] = 'Mã đơn hàng: ' . $order->order_code . '. Chúng tôi sẽ liên hệ với bạn sớm nhất.';
            } else {
                $data['title']   = 'Thanh toán chưa thành công';
                $data['message'] = 'Đơn hàng ' . $order->order_code . ' chưa được thanh toán. Sản phẩm vẫn còn trong giỏ hàng để bạn đặt lại.';
                $data['cartUrl'] = woocommerce_page_url('cart');
            }
        } else {
            $code  = request()->query('order_code');
            $order = is_string($code) && session('user_id')
                ? OrderModel::where('order_code', $code)->where('user_id', session('user_id'))->first()
                : null;

            if ($order && !in_array($order->status, OrderService::RELEASED, true)) {
                $data['success'] = true;
                $data['title']   = 'Đặt hàng thành công!';
                $data['message'] = 'Mã đơn hàng: ' . $order->order_code . '. Chúng tôi sẽ liên hệ với bạn sớm nhất.';
            } else {
                $data['title']   = $order ? 'Đơn hàng ' . $order->order_code . ' đã bị hủy' : 'Không tìm thấy đơn hàng';
                $data['message'] = '';
            }
        }

        woocommerce_get_template('checkout-success/content', ['page' => $data]);
    }
}
