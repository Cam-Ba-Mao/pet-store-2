<?php
    $summary = bm_cart()->getCartSummary();
?>
<div class="bm-cart-popup" id="cart-popup">
    <div class="bm-cart-popup__outer">
        <div class="bm-cart-popup__header">
            <div class="bm-cart-popup__title"><?= __('theme::cart-mini.title' ); ?></div>
            <div class="bm-cart-popup__close">
                <button class="bm-btn" type="button" id="cart-popup-close" aria-label="popup-close">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 384 512">
                        <path fill="#212121" d="M342.6 150.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0L192 210.7 86.6 105.4c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3L146.7 256 41.4 361.4c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0L192 301.3 297.4 406.6c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L237.3 256 342.6 150.6z"/>
                    </svg>
                </button>
            </div>
        </div>
        <div class="bm-cart-popup__body">
            <div class="bm-cart-popup__inner">
                <div class="bm-cart-popup__wrapper">
                    <div class="bm-cart-box">
                        <?php get_template_part('template-parts/fragment-refresh/popup-cart-products', ['cart' => $summary]); ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="bm-cart-popup__footer">
            <?php get_template_part('template-parts/fragment-refresh/popup-cart-footer', ['cart' => $summary]); ?>
        </div>
    </div>
</div>