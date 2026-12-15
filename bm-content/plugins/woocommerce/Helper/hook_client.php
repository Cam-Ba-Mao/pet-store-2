<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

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
    $paymentMethods = \BmContent\Plugins\Woocommerce\Models\PaymentMethodModel::query()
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
    $productId = (int) $request->input('product_id');
    $quantity = (int) $request->input('quantity', 1);
    $variationId = (int) $request->input('variation_id', 0);

    if (!$productId || !$quantity) {
        return response()->json(['message' => 'Sản phẩm hoặc số lượng không hợp lệ'], 400);
    }

    bm_cart()->add($productId, $quantity, $variationId);

    return response()->json([
        'success' => true,
        'message' => 'Đã thêm vào giỏ hàng',
        'cart' => bm_cart()->get(),
        'link_checkout' => url('/checkout'),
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

    $key = $request->input('key');
    $qty = (int) $request->input('qty', 0);

    if (empty($key) || $qty < 1) {
        return response()->json(['error' => true, 'message' => 'Cập nhật thất bại']);
    }

    $items = bm_cart()->get();

    if (!isset($items[$key])) {
        return response()->json(['error' => true, 'message' => 'Không tìm thấy sản phẩm trong giỏ']);
    }

    // kiểm tra tồn kho:
    $product = \BmContent\Plugins\Woocommerce\Models\ProductModel::find($items[$key]['product_id']);
    if (!$product || $product->status !== 'publish') {
        return response()->json(['error' => true, 'message' => 'Sản phẩm không còn tồn tại']);
    }

    // Nếu là sản phẩm biến thể
    if ($items[$key]['variation_id']) {
        $variation = \BmContent\Plugins\Woocommerce\Models\ProductVariationModel::find($items[$key]['variation_id']);
        if ($variation && $variation->manage_stock && $variation->stock_quantity < $qty) {
            return response()->json(['error' => true, 'message' => 'Số lượng vượt quá tồn kho biến thể']);
        }
    } else {
        // Sản phẩm đơn giản
        if ($product->manage_stock && $product->stock_quantity < $qty) {
            return response()->json(['error' => true, 'message' => 'Số lượng vượt quá tồn kho sản phẩm']);
        }
    }

    // Cập nhật giỏ hàng
    // Nếu user login -> update DB
    if (\BmAdmin\Core\Services\BmAuth::check()) {
        \Illuminate\Support\Facades\DB::table('bm_cart_items')
            ->where('user_id', session()->get('user_id'))
            ->where('product_id', $items[$key]['product_id'])
            ->where(function ($q) use ($items, $key) {
                if (empty($items[$key]['variation_id'])) {
                    $q->whereNull('variation_id');
                } else {
                    $q->where('variation_id', $items[$key]['variation_id']);
                }
            })
            ->update([
                'quantity'   => $qty,
                'updated_at' => now()
            ]);
    } else {
        // Guest -> update session
        $items[$key]['quantity'] = $qty;
        session()->put('cart_items', $items);
    }

    return response()->json(['error' => false, 'message' => 'Cập nhật thành công']);
    
});

add_action('bm_ajax_apply-coupon', function($request) {
    $code = $request->input('coupon_code');
    $result = bm_cart()->applyCoupon($code); // trả về mảng

    return response()->json([
        'success' => $result['success'],
        'message' => $result['message'],
    ]);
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
            
    $pageID = get_page_id_by_template('page-templates/checkout-success');
    $link   = $pageID ? get_page_link($pageID) : url('/checkout');

    $summary = bm_cart()->getCartSummary();

    if (empty($summary['items'])) {
        return response()->json(['success' => false, 'message' => 'Giỏ hàng trống.'], 400);
    }
    
    $validMethods = \BmContent\Plugins\Woocommerce\Models\PaymentMethodModel::where('enabled', 1)->pluck('id')->toArray();

    if (!in_array($request->payment_method_id, $validMethods)) {
        return response()->json([
            'success' => false,
            'message' => 'Phương thức thanh toán không hợp lệ.'
        ], 400);
    }

    try {
        \Illuminate\Support\Facades\DB::beginTransaction();

        $order = \BmContent\Plugins\Woocommerce\Models\OrderModel::create([
            'order_code'       => strtoupper(Str::random(10)),
            'customer_name'    => $request->customer_name,
            'customer_phone'   => $request->customer_phone,
            'customer_email'   => $request->customer_email,
            'customer_address' => $request->customer_address,
            'customer_note'    => $request->customer_note,
            'status'           => 'pending',
            'subtotal'         => $summary['total_price'],
            'shipping_fee'     => 0,
            'tax'              => 0,
            'total'            => $summary['final_total'],
            'coupon_code'      => $summary['coupon_code'],
            'discount_amount'  => $summary['discount'],
            'payment_method_id'   => $request->payment_method_id,
            'user_id'          => session('user_id') ?? null,
        ]);

        foreach ($summary['items'] as $item) {
            \BmContent\Plugins\Woocommerce\Models\OrderItemModel::create([
                'order_id'      => $order->id,
                'product_id'    => $item['id'],
                'variation_id'  => $item['variation_id'] ?? null,
                'product_title' => $item['title'],
                'quantity'      => $item['quantity'],
                'price'         => $item['price'],
                'total'         => $item['total'],
            ]);
        }

        bm_cart()->clear();
        bm_cart()->removeCoupon();

        \Illuminate\Support\Facades\DB::commit();

        $paymentMethod = \BmContent\Plugins\Woocommerce\Models\PaymentMethodModel::find($request->payment_method_id);
        $bankInfo = [];

        if ($paymentMethod && $paymentMethod->code === 'bank_transfer') {
            $settings = $paymentMethod->settings;

            $bankInfo = [
                'bank_name'     => $settings['bank_name'] ?? '',
                'account_name'  => $settings['account_name'] ?? '',
                'account_number'=> $settings['account_number'] ?? '',
                'note'          => str_replace('{order_code}', $order->order_code, $settings['note_format'] ?? $order->order_code),
                'amount'        => $summary['final_total']
            ];

            return response()->json([
                'success' => true,
                'message' => 'Đặt hàng thành công!',
                'link_checkout_success' => $link ?? url('/checkout'),
                'order_code' => $order->order_code,
                'bank_info' => $bankInfo,
            ]);
        }

        if ($paymentMethod && $paymentMethod->code === 'vnpay') {
            $settings = $paymentMethod->settings;

            $vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
            $vnp_Returnurl = $link;
            $vnp_TmnCode = "FM8LZBZH";
            $vnp_HashSecret = "XP4RCMEY48XD61Y8OQ2JT0L41DXGR6PP";

            $orderCode     = $order->order_code;
            $vnp_TxnRef    = $orderCode;
            $vnp_OrderInfo = "Thanh toan don hang $orderCode";
            $vnp_OrderType = "billpayment";
            $vnp_Amount    = ($summary['final_total']) * 100;
            $vnp_Locale    = "vn";
            $vnp_IpAddr    = $_SERVER['REMOTE_ADDR'];

            $inputData = [
                "vnp_Version"   => "2.1.0",
                "vnp_TmnCode"   => $vnp_TmnCode,
                "vnp_Amount"    => $vnp_Amount,
                "vnp_Command"   => "pay",
                "vnp_CreateDate"=> date('YmdHis'),
                "vnp_CurrCode"  => "VND",
                "vnp_IpAddr"    => $vnp_IpAddr,
                "vnp_Locale"    => $vnp_Locale,
                "vnp_OrderInfo" => $vnp_OrderInfo,
                "vnp_OrderType" => $vnp_OrderType,
                "vnp_ReturnUrl" => $vnp_Returnurl,
                "vnp_TxnRef"    => $vnp_TxnRef,
            ];

            ksort($inputData);

            $hashDataArr = [];
            $queryArr = [];

            foreach ($inputData as $key => $value) {
                $hashDataArr[] = urlencode($key) . "=" . urlencode($value);
                $queryArr[] = urlencode($key) . "=" . urlencode($value);
            }

            $hashData = implode('&', $hashDataArr);
            $queryString = implode('&', $queryArr);

            $vnp_SecureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);

            $vnp_Url = $vnp_Url . "?" . $queryString . "&vnp_SecureHash=" . $vnp_SecureHash;

            return response()->json([
                'success' => true,
                'redirect_url' => $vnp_Url
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đặt hàng thành công!',
            'link_checkout_success' => $link ?? url('/checkout'),
            'order_code' => $order->order_code,
        ]);

    } catch (\Exception $e) {
        \Illuminate\Support\Facades\DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Lỗi xử lý đơn hàng: ' . $e->getMessage(),
        ], 500);
    }
});

// Đặt đoạn này trong boot() của PluginServiceProvider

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