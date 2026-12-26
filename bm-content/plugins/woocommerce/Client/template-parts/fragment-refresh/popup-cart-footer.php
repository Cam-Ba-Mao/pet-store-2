<?php
    $check = \BmAdmin\Core\Services\BmAuth::check();
?>
<?php if (!empty($cart['items']) && count($cart['items'])): ?>
<div class="bm-cart-box-total">
    <div class="bm-cart-box-total__inner">
        <div class="bm-cart-box-total__title"><?= __('theme::cart-mini.total' ); ?> (<?= $cart['total_quantity'] ?> <?= __('theme::cart-mini.items' ); ?>)</div>
        <div class="bm-cart-box-total__content"><?= number_format($cart['total_price']) ?>đ</div>
        <div class="bm-cart-box-total__desc"><?= __('theme::cart-mini.shipping_and_discounts' ); ?></div>
    </div>
</div>
<?php if($check): ?>
<a class="bm-btn bm-btn-primary" href="<?= woocommerce_page_url('checkout'); ?>"><?= __('theme::cart-mini.checkout' ); ?></a>
<?php else: ?>
    <a class="bm-btn bm-btn-primary" href="<?= woocommerce_page_url('login'); ?>"><?= __('theme::cart-mini.login_to_checkout' ); ?></a>
<?php endif; ?>
<a class="bm-btn bm-btn-outline-primary" href="<?= woocommerce_page_url('cart'); ?>"><?= __('theme::cart-mini.view_cart' ); ?></a>
<?php endif; ?>
