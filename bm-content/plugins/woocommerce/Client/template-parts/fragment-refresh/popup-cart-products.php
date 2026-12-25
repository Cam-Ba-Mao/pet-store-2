<?php if (!empty($cart['items'])): ?>
<div class="bm-cart-box-products">
    <?php foreach ($cart['items'] as $product): ?>
    <?php woocommerce_get_template('common/cart-box-products-item', ['product' => $product]); ?>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="product-empty">
    <p><?= __('woocommerce::global.Giỏ hàng của bạn đang trống') ?></p>
    <a class="bm-btn bm-btn-primary" href="<?= woocommerce_page_url('shop') ?>"><?= __('woocommerce::global.Xem sản phẩm') ?></a>
</div>
<?php endif; ?>
