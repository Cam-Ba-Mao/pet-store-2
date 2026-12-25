<h2><?= __('woocommerce::global.Đơn hàng của bạn') ?></h2>
<div class="bm-cart-box-products">
    <?php foreach ($products['items'] as $product): ?>
    <?php woocommerce_get_template('common/cart-box-products-item', ['product' => $product, 'isQuantity' => true]); ?>
    <?php endforeach; ?>
</div>
<?php woocommerce_get_template('common/cart-summary', ['products' => $products]); ?>

<h2><?= __('woocommerce::global.Phương thức thanh toán') ?></h2>
<ul class="bm-checkout-payment">
    <?php foreach ($paymentMethods as $index => $method): ?>
    <?php $inputId = 'checkout-payment-' . $method['code']; ?>
    <li>
        <input type="radio" name="payment_method_id" id="<?= $inputId ?>" value="<?= $method['id'] ?>" <?= $index === 0 ? 'checked' : '' ?>>
        <label for="<?= $inputId ?>">
            <span>
                <b><?= e($method['name']) ?></b>
                <?php if (!empty($method['description'])): ?>
                <small><?= e($method['description']) ?></small>
                <?php endif; ?>
            </span>
            <?php if (!empty($method['icon'])): ?>
            <img src="<?= upload_url($method['icon']) ?>" alt="" width="40" height="28">
            <?php endif; ?>
        </label>
    </li>
    <?php endforeach; ?>
</ul>
<button class="bm-btn bm-btn-primary" type="button" id="place_order_btn"><?= __('woocommerce::global.Đặt hàng') ?> · <?= woocommerce_price($products['final_total']) ?></button>
