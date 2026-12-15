<?php 
    $products = $data['products'];
    $paymentMethods = $data['payment_methods'];
    $user = $data['user']; 
    // dd($user);
?>
<section class="bm-checkout">
    <div class="container">
        <h1>Xác nhận đơn hàng</h1>
        <div class="bm-cart__coupon">
            <div class="bm-cart__coupon--text">Bạn có phiếu giảm giá không?</div>
            <div class="bm-cart__coupon--form" style="display:none">
                <div class="bm-cart-box-coupon">
                    <div class="bm-cart-box-coupon__inner">
                        <div class="bm-cart-box-coupon__input">
                            <input type="text" id="coupon-code" placeholder="Mã ưu đãi">
                        </div>
                        <div class="bm-cart-box-coupon__button">
                            <button type="button" id="apply-coupon-btn">Áp dụng</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-6">
                <div class="bm-checkout__content">
                    <h2 class="bm-title">Thông tin giao hàng</h2>
                    <div class="bm-field-container">
                        <div class="bm-field">
                            <label class="bm-field-label" for="customer_name">Họ tên <span class="bm-required-label">*</span></label>
                            <input class="bm-form-control" type="text" id="customer_name" placeholder="Họ tên" value="<?= $user['display_name'] ?? ''; ?>" required>                            
                        </div>
                        <div class="bm-field"> 
                            <label class="bm-field-label" for="customer_phone">Điện thoại <span class="bm-required-label">*</span></label>
                            <input class="bm-form-control" type="text" id="customer_phone" placeholder="Điện thoại" value="<?= $user['phone'] ?? ''; ?>" required>
                        </div>
                        <div class="bm-field"> 
                            <label class="bm-field-label" for="customer_email">Email <span class="bm-required-label">*</span></label>
                            <input class="bm-form-control" type="email" id="customer_email" placeholder="Email" value="<?= $user['user_email'] ?? ''; ?>" required>
                        </div>
                        <div class="bm-field"> 
                            <label class="bm-field-label" for="customer_address">Địa chỉ nhận hàng <span class="bm-required-label">*</span></label>
                            <input class="bm-form-control" type="text" id="customer_address" placeholder="Ví dụ: 52, đường Trần Hương Đạo" value="<?= $user['shipping_address'] ?? ''; ?>" required>
                        </div>
                        <div class="bm-field">
                            <label class="bm-field-label" for="customer_note">Ghi chú</label>
                            <textarea class="bm-form-control" type="text" id="customer_note" placeholder="Ghi chú về đơn hàng"></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="bm-checkout-detail">
                    <?php get_template_part('template-parts/fragment-refresh/checkout-detail', [
                        'products' => $products,
                        'paymentMethods' => $paymentMethods
                    ]); ?>
                </div>
            </div>
        </div>
    </div>
</section>