<?php
// $isQuantity: chỉ xem, không sửa số lượng (trang thanh toán)
$readonly = isset($isQuantity);
$link = get_product_link($product['id']);
$onSale = $product['sale_price'] && $product['sale_price'] < $product['price'];
?>
<div class="bm-cart-box-products__item">
    <a class="bm-cart-box-products__image" href="<?= $link ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= upload_url($product['thumbnail']) ?>" alt="" width="88" height="88" loading="lazy">
        <?php if ($readonly): ?>
        <span class="bm-cart-box-products__count"><?= (int) $product['quantity'] ?></span>
        <?php endif; ?>
    </a>
    <div class="bm-cart-box-products__information">
        <a class="bm-cart-box-products__name" href="<?= $link ?>"><?= e($product['title']) ?></a>
        <?php if ($product['attribute_summary']): ?>
        <p class="bm-cart-box-products__description"><?= e($product['attribute_summary']) ?></p>
        <?php endif; ?>
        <?php if (!empty($product['error'])): ?>
        <p class="bm-cart-box-products__error"><?= e($product['error']) ?></p>
        <?php endif; ?>
        <?php if (!$readonly): ?>
        <div class="bm-cart-box-products__unit">
            <?php if ($onSale): ?>
            <del class="price-old"><?= woocommerce_price($product['price']) ?></del>
            <?php endif; ?>
            <?= woocommerce_price($product['unit_price']) ?>
        </div>
        <?php endif; ?>
    </div>
    <div class="bm-cart-box-products__price"><?= woocommerce_price($product['total']) ?></div>
    <?php if (!$readonly): ?>
    <div class="bm-cart-box-products__footer">
        <?php woocommerce_get_template('common/quantity', [
            'value' => $product['quantity'],
            'max' => $product['max_quantity'] ?? 999,
            'key' => $product['id'] . '_' . ($product['variation_id'] ?? 0),
        ]); ?>
        <button class="bm-cart-box-products__remove" type="button" data-product-id="<?= $product['id'] ?>" data-variation-id="<?= $product['variation_id'] ?? 0 ?>"><?= __('woocommerce::global.Xóa') ?></button>
    </div>
    <?php endif; ?>
</div>
