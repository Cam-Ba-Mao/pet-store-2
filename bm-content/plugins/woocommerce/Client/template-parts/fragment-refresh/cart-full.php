<?php $shopUrl = woocommerce_page_url('shop'); ?>
<?php if ($products['items']): ?>
<div class="bm-cart__body">
    <div class="bm-cart-box-products">
        <?php foreach ($products['items'] as $product): ?>
        <?php woocommerce_get_template('common/cart-box-products-item', ['product' => $product]); ?>
        <?php endforeach; ?>
    </div>
    <aside class="bm-cart__side">
        <?php woocommerce_get_template('common/coupon-form'); ?>
        <?php woocommerce_get_template('common/cart-summary', ['products' => $products]); ?>
        <?php if (\BmAdmin\Core\Services\BmAuth::check()): ?>
        <a class="bm-btn bm-btn-primary" href="<?= woocommerce_page_url('checkout') ?>"><?= __('woocommerce::global.Thanh toán') ?></a>
        <?php else: ?>
        <a class="bm-btn bm-btn-primary" href="<?= woocommerce_page_url('login') ?>"><?= __('woocommerce::global.Đăng nhập để thanh toán') ?></a>
        <?php endif; ?>
        <a class="bm-cart__continue" href="<?= $shopUrl ?>"><?= __('woocommerce::global.Tiếp tục mua sắm') ?></a>
    </aside>
</div>
<?php else: ?>
<div class="bm-empty">
    <p><?= __('woocommerce::global.Giỏ hàng của bạn đang trống') ?></p>
    <a class="bm-btn bm-btn-primary" href="<?= $shopUrl ?>"><?= __('woocommerce::global.Xem sản phẩm') ?></a>
</div>
<?php endif; ?>
