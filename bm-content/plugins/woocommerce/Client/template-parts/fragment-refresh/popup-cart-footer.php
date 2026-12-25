<?php if (!empty($cart['items'])): ?>
<div class="bm-cart-box-total">
    <span><?= __('woocommerce::global.Tạm tính') ?> <small>(<?= $cart['total_quantity'] ?> <?= __('woocommerce::global.món') ?>)</small></span>
    <strong><?= woocommerce_price($cart['total_price']) ?></strong>
</div>
<?php if (\BmAdmin\Core\Services\BmAuth::check()): ?>
<a class="bm-btn bm-btn-primary" href="<?= woocommerce_page_url('checkout') ?>"><?= __('woocommerce::global.Thanh toán') ?></a>
<?php else: ?>
<a class="bm-btn bm-btn-primary" href="<?= woocommerce_page_url('login') ?>"><?= __('woocommerce::global.Đăng nhập để thanh toán') ?></a>
<?php endif; ?>
<a class="bm-btn bm-btn-outline-primary" href="<?= woocommerce_page_url('cart') ?>"><?= __('woocommerce::global.Xem giỏ hàng') ?></a>
<?php endif; ?>
