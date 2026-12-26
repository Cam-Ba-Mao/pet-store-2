<div class="bm-checkout-detail__header">
    <h2 class="bm-title">Sản phẩm đã chọn</h2>
</div>
<div class="bm-checkout-detail__body">
    <div class="bm-cart-box-products">
        <?php foreach($products['items'] as $product) : ?>
        <?php woocommerce_get_template('common/cart-box-products-item', ['product' => $product, 'isQuantity' => true]); ?>
        <?php endforeach; ?>
    </div>
    <div class="bm-cart-box-summary">
        <div class="bm-cart-box-summary__inner">
            <div class="bm-cart-box-summary__item">
                <div class="bm-cart-box-summary__title">Tạm tính</div>
                <div class="bm-cart-box-summary__content"><?= number_format($products['total_price']); ?>đ</div>
            </div>
            <div class="bm-cart-box-summary__item">
                <div class="bm-cart-box-summary__title">Giao hàng</div>
                <div class="bm-cart-box-summary__content"><?= $products['shipping_fee'] > 0 ? number_format($products['shipping_fee']) . 'đ' : 'Miễn phí'; ?></div>
            </div>
            <?php if($products['discount'] > 0): ?>
            <div class="bm-cart-box-summary__item">
                <div class="bm-cart-box-summary__title">Giảm giá</div>
                <div class="bm-cart-box-summary__content">
                    <?= $products['discount'] > 0 ? '-' . number_format($products['discount']) . 'đ' : '0đ'; ?>
                </div>
                <div class="bm-cart-box-summary__coupon-list">
                    <ul>
                        <li>
                            <span class="code-coupon"><?= $products['coupon_code'] ?? '' ?></span>
                            <button class="code-coupon-remove">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" role="img" class="wc-block-components-chip__remove-icon" aria-hidden="true" focusable="false">
                                    <path d="M12 13.06l3.712 3.713 1.061-1.06L13.061 12l3.712-3.712-1.06-1.06L12 10.938 8.288 7.227l-1.061 1.06L10.939 12l-3.712 3.712 1.06 1.061L12 13.061z"></path>
                                </svg>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="bm-cart-box-total">
        <div class="bm-cart-box-total__inner">
            <div class="bm-cart-box-total__title">Tổng cộng (<?= $products['total_quantity']; ?> sản phẩm)</div>
            <div class="bm-cart-box-total__content">
                <strong><?= number_format($products['final_total']); ?></strong>
                <small class="includes_tax">đ</small>
            </div>
        </div>
    </div>
</div>
<div class="bm-checkout-detail__payment">
    <h2 class="bm-title">Phương thức thanh toán</h2>
    <div id="payment">
        <ul class="bm-checkout-payment">
            <?php foreach($paymentMethods as $index => $paymentMethod): ?>
            <?php 
                $inputId = 'checkout-payment-'. $paymentMethod['code'];    
            ?>
            <li class="bm-checkout-payment__item">
                <input type="radio" name="payment_method_id" id="<?= $inputId; ?>" value="<?= $paymentMethod['id']; ?>" <?= $index == 0 ? 'checked' : '' ?> >
                <label for="<?= $inputId; ?>">
                    <div class="bm-checkout-payment__header">
                        <div class="bm-checkout-payment__brand">
                            <img src="<?= upload_url($paymentMethod['icon']); ?>" alt="">
                        </div>
                        <div class="bm-checkout-payment__title"><?= $paymentMethod['name']; ?></div>
                    </div>
                    <?php if(!empty($paymentMethod['description'])): ?>
                    <div class="bm-checkout-payment__body">
                        <p><?= $paymentMethod['description']; ?></p>
                    </div>
                    <?php endif; ?>
                </label>
            </li>
            <?php endforeach; ?>
        </ul>
        <button class="bm-btn bm-btn-primary" id="place_order_btn">Đặt hàng (<?= number_format($products['final_total']); ?>đ)</button>
    </div>
</div>