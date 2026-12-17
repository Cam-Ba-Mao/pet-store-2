<?php
namespace BmContent\Plugins\Woocommerce\Client\Pages;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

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
            $cartPageID = get_page_id_by_template('page-templates/cart');
            $cartUrl = $cartPageID ? get_page_link($cartPageID) : '/';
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
            bm_enqueue_style('checkout-sections', plugin_url('woocommerce/html/dist/css/pages/checkout-sections.min.css'), true);
            bm_enqueue_style('checkout', plugin_url('woocommerce/html/dist/css/pages/checkout.min.css'), true);
            // bm_enqueue_script('checkout-sections', plugin_url('woocommerce/html/dist/js/pages/checkout-sections.min.js'), true);
            bm_enqueue_script('checkout', plugin_url('woocommerce/html/dist/js/pages/checkout.min.js'), true);
            bm_enqueue_style('cart', plugin_url('woocommerce/html/dist/css/pages/cart.min.css'), true);
            bm_enqueue_script('cart', plugin_url('woocommerce/html/dist/js/pages/cart.min.js'), true);
        }

        if (is_page_template('page-templates/checkout-success')) {
            bm_enqueue_style('checkout-success', plugin_url('woocommerce/html/dist/css/pages/checkout-success.min.css'), true);
            bm_enqueue_script('checkout-success', plugin_url('woocommerce/html/dist/js/pages/checkout-success.min.js'), true);
            bm_enqueue_script('cart', plugin_url('woocommerce/html/dist/js/pages/cart.min.js'), true);
        }
    }

    public static function contentCheckout($id)
    {
        $check = \BmAdmin\Core\Services\BmAuth::check();

        if (!$check) {
            $loginPageID = get_page_id_by_template('page-templates/login');
            $linkLogin = $loginPageID ? get_page_link($loginPageID) : '/login';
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
        $data = array_merge($data, get_fields($id) ?? []);

        $shopPageId = get_page_id_by_template('page-templates/shop');
        $shopUrl = $shopPageId ? get_page_link($shopPageId) : url('/shop');
        $data['shopUrl'] = $shopUrl;

        $paymentMethod = \BmContent\Plugins\Woocommerce\Models\PaymentMethodModel::where('code', 'vnpay')->first();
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
                    woocommerce_get_template('checkout-success/content', ['page' => $data]);
                } else {
                    $data['message'] = 'Thanh toán thất bại';
                    bm_cart()->clear();
                    \BmContent\Plugins\Woocommerce\Models\OrderModel::where('order_code', $orderCode)
                        ->update(['status' => 'failed']);
                    woocommerce_get_template('checkout-success/content', ['page' => $data]);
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
            woocommerce_get_template('checkout-success/content', ['page' => $data]);
        }
    }
}