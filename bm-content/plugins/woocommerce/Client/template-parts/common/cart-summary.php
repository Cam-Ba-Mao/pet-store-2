<div class="bm-cart-box-summary">
    <div class="bm-cart-box-summary__item">
        <span><?= __('woocommerce::global.Tạm tính') ?></span>
        <span><?= woocommerce_price($products['total_price']) ?></span>
    </div>
    <div class="bm-cart-box-summary__item">
        <span><?= __('woocommerce::global.Giao hàng') ?></span>
        <span><?= $products['shipping_fee'] > 0 ? woocommerce_price($products['shipping_fee']) : __('woocommerce::global.Miễn phí') ?></span>
    </div>
    <?php if ($products['discount'] > 0): ?>
    <div class="bm-cart-box-summary__item is-discount">
        <span><?= __('woocommerce::global.Giảm giá') ?></span>
        <span>-<?= woocommerce_price($products['discount']) ?></span>
    </div>
    <ul class="bm-cart-box-summary__coupon-list">
        <li>
            <span class="code-coupon"><?= e($products['coupon_code']) ?></span>
            <button class="code-coupon-remove" type="button" aria-label="<?= __('woocommerce::global.Bỏ mã giảm giá') ?>">×</button>
        </li>
    </ul>
    <?php endif; ?>
</div>
<div class="bm-cart-box-total">
    <span><?= __('woocommerce::global.Tổng cộng') ?> <small>(<?= $products['total_quantity'] ?> <?= __('woocommerce::global.món') ?>)</small></span>
    <strong><?= woocommerce_price($products['final_total']) ?></strong>
</div>
