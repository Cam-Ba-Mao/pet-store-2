<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\Woocommerce\Models\PaymentMethodModel;
use BmContent\Plugins\Woocommerce\Services\OrderMailService;
use BmContent\Plugins\Woocommerce\Services\OrderService;
use BmContent\Plugins\Woocommerce\Services\VnpayService;

add_action('bm_ajax_wc_fragment_refresh', function () {
    $summary = bm_cart()->getCartSummary();
    $fragments = [];

    // SET LOCALE FROM AJAX
    $lang = request()->input('lang');
    if ($lang) {
        app()->setLocale($lang);
    }

    // Badge số lượng sản phẩm
    $fragments['.bm-btn-cart'] = $summary['total_quantity'];

    // MINI CART (popup hoặc header cart)
    ob_start();
    woocommerce_get_template('fragment-refresh/popup-cart-products', ['cart' => $summary]);
    $fragments['#cart-popup .bm-cart-box'] = ob_get_clean();

    ob_start();
    woocommerce_get_template('fragment-refresh/popup-cart-footer', ['cart' => $summary]);
    $fragments['#cart-popup .bm-cart-popup__footer'] = ob_get_clean();

    // CART PAGE (trang chi tiết giỏ hàng)
    ob_start();
    woocommerce_get_template('fragment-refresh/cart-full', ['products' => $summary]);
    $fragments['#bm-cart-full-wrapper'] = ob_get_clean();
    
    // CHECKOUT PAGE (trang thanh toán)
    ob_start();
    $paymentMethods = PaymentMethodModel::query()
        ->where('enabled', 1)
        ->orderBy('sort_order')
        ->get()
        ->toArray();
    woocommerce_get_template('fragment-refresh/checkout-detail', [
        'products' => $summary,
        'paymentMethods' => $paymentMethods
    ]);
    $fragments['.bm-checkout-detail'] = ob_get_clean();

    return response()->json([
        'success' => true,
        'fragments' => $fragments,
    ]);
});

add_action('bm_ajax_add_to_cart', function($request) {
    // Để link thanh toán (nút Mua ngay) đúng ngôn ngữ khách đang xem
    if ($lang = $request->input('lang')) {
        app()->setLocale($lang);
    }

    $result = bm_cart()->add(
        $request->input('product_id'),
        $request->input('quantity', 1),
        $request->input('variation_id', 0)
    );

    if (!$result['success']) {
        return response()->json($result);
    }

    return response()->json($result + [
        'cart' => bm_cart()->get(),
        'link_checkout' => woocommerce_page_url('checkout'),
    ]);
});

add_action('bm_ajax_remove_from_cart', function($request) {
    $productId = (int) $request->input('product_id');
    $variationId = (int) $request->input('variation_id', 0);

    if (!$productId) {
        return response()->json(['message' => 'Thiếu ID sản phẩm'], 400);
    }

    $key = bm_cart()->generateKey($productId, $variationId);
    bm_cart()->remove($key);

    return response()->json([
        'success' => true,
        'message' => 'Đã xóa sản phẩm khỏi giỏ hàng',
        'cart' => bm_cart()->getCartSummary(), // Gửi lại cart mới để cập nhật UI
    ]);
});

add_action('bm_ajax_update_cart', function($request) {
    $result = bm_cart()->update((string) $request->input('key'), $request->input('qty', 0));

    return response()->json(['error' => !$result['success'], 'message' => $result['message']]);
});

add_action('bm_ajax_apply-coupon', function($request) {
    return response()->json(bm_cart()->applyCoupon($request->input('coupon_code')));
});

add_action('bm_ajax_remove-coupon', function($request) {
    $code = $request->input('coupon_code');
    $currentCode = session('cart_coupon');

    if (!$currentCode || $currentCode !== $code) {
        return response()->json([
            'success' => false,
            'message' => 'Mã giảm giá không khớp hoặc đã bị xoá.',
        ]);
    }

    bm_cart()->removeCoupon();

    return response()->json([
        'success' => true,
        'message' => 'Mã ưu đãi "' . $code . '" đã bị xóa khỏi giỏ hàng của bạn.',
    ]);
});

add_action('bm_ajax_place-order', function($request) {
    $fail = fn ($message, $status = 422) => response()->json(['success' => false, 'message' => $message], $status);

    if (!\BmAdmin\Core\Services\BmAuth::check()) {
        return $fail('Vui lòng đăng nhập để đặt hàng.', 401);
    }

    // Đường dẫn trang đặt hàng thành công theo ngôn ngữ khách đang xem
    if ($lang = $request->input('lang')) {
        app()->setLocale($lang);
    }

    $customer = $request->only(['customer_name', 'customer_phone', 'customer_email', 'customer_address', 'customer_note']);
    if ($error = OrderService::customerError($customer)) {
        return $fail($error);
    }

    $method = PaymentMethodModel::where('enabled', 1)->find($request->input('payment_method_id'));
    if (!$method) {
        return $fail('Phương thức thanh toán không hợp lệ.');
    }
    if ($method->code === 'vnpay' && !VnpayService::isConfigured($method)) {
        return $fail('Thanh toán VNPay chưa sẵn sàng, vui lòng chọn phương thức khác.');
    }

    try {
        $order = OrderService::place($customer, $method);
    } catch (\DomainException $e) {
        return $fail($e->getMessage());
    } catch (\Throwable $e) {
        report($e);
        return $fail('Có lỗi khi xử lý đơn hàng, vui lòng thử lại.', 500);
    }

    $successUrl = woocommerce_page_url('checkout-success');

    // Đơn VNPay chỉ gửi email khi đã thanh toán, xem VnpayService
    if ($method->code === 'vnpay') {
        // Để trả hàng lại giỏ nếu khách quay về mà chưa thanh toán
        session(['vnpay_order' => $order->order_code]);

        return response()->json([
            'success' => true,
            'redirect_url' => VnpayService::paymentUrl($order, $method, $successUrl),
        ]);
    }

    $result = [
        'success' => true,
        'message' => 'Đặt hàng thành công!',
        'link_checkout_success' => $successUrl,
        'order_code' => $order->order_code,
    ];

    if ($bankInfo = OrderService::bankInfo($order)) {
        $result['bank_info'] = $bankInfo;
    }

    OrderMailService::newOrder($order);

    return woocommerce_finish_json($result);
});

// 1. Xử lý khi Polylang BẬT và khớp custom type của Woocommerce
add_filter('frontend_router_pll_resolve', function($response, $slug, $lang) {
    if (!has_filter('pll_resolve_slug')) return $response;

    // Check sản phẩm single
    if ($realProductSlug = apply_filters('pll_resolve_slug', $slug, 'product', $lang)) {
        return app(\BmContent\Plugins\Woocommerce\Client\Controllers\ProductController::class)->show($realProductSlug);
    }

    // Check danh mục sản phẩm
    if ($realCatSlug = apply_filters('pll_resolve_slug', $slug, 'product_category', $lang)) {
        return app(\BmContent\Plugins\Woocommerce\Client\Controllers\ProductCategoryController::class)->show($realCatSlug);
    }

    return $response;
}, 10, 3);

// 2. Xử lý Fallback khi Polylang TẮT (Hoặc không tìm thấy bản dịch)
add_filter('frontend_router_fallback', function($response, $slug) {
    $productBase = get_option('product_slug'); 
    $productCategoryBase = get_option('product_category_base') ?: 'product-category';
    
    // Sử dụng string class hoặc thông qua biến để gọi một cách an toàn
    $productModel = \BmContent\Plugins\Woocommerce\Models\ProductModel::class;
    $productCatModel = \BmContent\Plugins\Woocommerce\Models\ProductCategoryModel::class;
    
    $productController = \BmContent\Plugins\Woocommerce\Client\Controllers\ProductController::class;
    $productCatController = \BmContent\Plugins\Woocommerce\Client\Controllers\ProductCategoryController::class;

    // --- Xử lý Product Single ---
    if ($productBase) {
        if (str_starts_with($slug, $productBase.'/')) {
            $slugWithoutBase = substr($slug, strlen($productBase)+1);
            if ($product = $productModel::where('slug', $slugWithoutBase)->first()) {
                return app($productController)->show($product->slug);
            }
        }
    } else {
        if ($product = $productModel::where('slug', $slug)->first()) {
            return app($productController)->show($product->slug);
        }
    }

    // --- Xử lý Product Category ---        
    if ($productCategoryBase) {
        if (str_starts_with($slug, $productCategoryBase.'/')) {
            $slugWithoutBase = substr($slug, strlen($productCategoryBase)+1);
            if ($productCategory = $productCatModel::where('slug', $slugWithoutBase)->first()) {
                return app($productCatController)->show($productCategory->slug);
            }
        }
    } else {
        if ($productCategory = $productCatModel::where('slug', $slug)->first()) {
            return app($productCatController)->show($productCategory->slug);
        }
    }

    return $response;
}, 10, 2);

// Nằm trong hàm boot() của PluginServiceProvider hoặc file khởi tạo hook của Plugin Woocommerce
add_filter('register_category_model_map', function($map) {
    // Đăng ký product_category trỏ thẳng tới Namespace mới trong Plugin
    $map['product_category'] = \BmContent\Plugins\Woocommerce\Models\ProductCategoryModel::class;
    
    return $map;
});

// 1. Đăng ký các bảng dữ liệu của Woocommerce vào Polylang
add_filter('pll_register_translation_tables', function($tables) {
    $tables['product']          = 'bm_products';
    $tables['product_category'] = 'bm_product_categories';
    return $tables;
});

// 2. Đăng ký các cấu hình base đường dẫn (slug base) vào Polylang
add_filter('pll_register_base_slugs', function($baseSlugs) {
    $baseSlugs['product']          = get_option('product_slug');
    $baseSlugs['product_category'] = get_option('product_category_base') ?: 'product-category';
    return $baseSlugs;
});