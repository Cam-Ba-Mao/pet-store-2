<?php $summary = bm_cart()->getCartSummary(); ?>
<div class="bm-cart-popup" id="cart-popup" role="dialog" aria-label="<?= __('woocommerce::global.Giỏ hàng') ?>">
    <div class="bm-cart-popup__outer">
        <div class="bm-cart-popup__header">
            <div class="bm-cart-popup__title"><?= __('woocommerce::global.Giỏ hàng') ?></div>
            <button type="button" id="cart-popup-close" aria-label="<?= __('woocommerce::global.Đóng') ?>">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <div class="bm-cart-popup__body bm-cart-box">
            <?php woocommerce_get_template('fragment-refresh/popup-cart-products', ['cart' => $summary]); ?>
        </div>
        <div class="bm-cart-popup__footer">
            <?php woocommerce_get_template('fragment-refresh/popup-cart-footer', ['cart' => $summary]); ?>
        </div>
    </div>
</div>
