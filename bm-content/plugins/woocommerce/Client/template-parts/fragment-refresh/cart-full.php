<?php
    $checkoutUrl = woocommerce_page_url('checkout');
    $shopUrl = woocommerce_page_url('shop');
?>
<?php if($products['items']): ?>
<div class="bm-cart__coupon">
    <div class="bm-cart__coupon--text"><?= __('woocommerce::global.Bạn có mã giảm giá' ); ?></div>
    <div class="bm-cart__coupon--form" style="display:none">
        <div class="bm-cart-box-coupon">
            <div class="bm-cart-box-coupon__inner">
                <div class="bm-cart-box-coupon__input">
                    <input type="text" id="coupon-code" placeholder="<?= __('woocommerce::global.Mã ưu đãi' ); ?>">
                </div>
                <div class="bm-cart-box-coupon__button">
                    <button type="button" id="apply-coupon-btn"><?= __('woocommerce::global.Áp dụng' ); ?></button>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="bm-cart__body">
    <div class="bm-cart-box">
        <div class="bm-cart-box-products">
            <div class="bm-cart-box-products__label"><?= __('woocommerce::global.Sản phẩm' ); ?></div>
            <?php foreach ($products['items'] as $product): ?>
            <?php woocommerce_get_template('common/cart-box-products-item', ['product' => $product]); ?>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="bm-cart-box-summary">
        <div class="bm-cart-box-summary__inner">
            <div class="bm-cart-box-summary__item">
                <div class="bm-cart-box-summary__title"><?= __('woocommerce::global.Tạm tính' ); ?></div>
                <div class="bm-cart-box-summary__content"><?= number_format($products['total_price']); ?>đ</div>
            </div>
            <div class="bm-cart-box-summary__item">
                <div class="bm-cart-box-summary__title"><?= __('woocommerce::global.Giao hàng' ); ?></div>
                <div class="bm-cart-box-summary__content"><?= $products['shipping_fee'] > 0 ? number_format($products['shipping_fee']) . 'đ' : 'Miễn phí'; ?></div>
            </div>
            <?php if($products['discount'] > 0): ?>
            <div class="bm-cart-box-summary__item">
                <div class="bm-cart-box-summary__title"><?= __('woocommerce::global.Giảm giá' ); ?></div>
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
            <div class="bm-cart-box-total__title"><?= __('woocommerce::global.Tổng cộng' ); ?> (<?= $products['total_quantity']; ?> <?= __('woocommerce::global.món' ); ?>)</div>
            <div class="bm-cart-box-total__content"><strong><?= number_format($products['final_total']); ?></strong><small class="includes_tax">đ</small></div>
        </div>
    </div>
</div>
<div class="bm-cart__footer">
    <div class="bm-cart-buttons">
        <div class="bm-cart-buttons__item">
            <a class="bm-btn bm-btn-outline-primary" href="<?= $shopUrl; ?>"><?= __('woocommerce::global.Tiếp tục mua sắm' ); ?></a>
        </div>
        <?php 
            $check = \BmAdmin\Core\Services\BmAuth::check();
        ?>
        <div class="bm-cart-buttons__item">
            <?php if($check): ?>
            <a class="bm-btn bm-btn-primary" href="<?= $checkoutUrl; ?>">
                <?= __('woocommerce::global.Thanh toán' ); ?>
            </a>
            <?php else: ?>
            <a class="bm-btn bm-btn-primary" href="<?= woocommerce_page_url('login'); ?>">
                <?= __('woocommerce::global.Đăng nhập để thanh toán' ); ?>
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php else: ?>
<div class="bm-cart__empty"> 
    <div class="bm-cart__empty--desc"><?= __('woocommerce::global.Giỏ hàng của bạn hiện đang trống.' ); ?></div>
    <div class="bm-cart__empty--cta">
        <a class="bm-btn bm-btn-primary" href="<?= $shopUrl; ?>"><?= __('woocommerce::global.Quay lại cửa hàng' ); ?></a>
    </div>
</div>
<?php endif; ?>