<?php
/** @var \BmContent\Plugins\Woocommerce\Models\ProductModel $product */
if (empty($product)) {
    return;
}

$link = get_product_link($product->id);
$soldOut = $product->isOutOfStock();
$percent = $soldOut ? 0 : woocommerce_sale_percent($product);
?>
<article class="bm-product__item">
    <a class="bm-product__item--image" href="<?= $link ?>" tabindex="-1" aria-hidden="true">
        <?= responsiveImage(upload_url($product->thumbnail), [
            'alt' => '',
            'sizes' => [360, 480, 768, 1024],
            'sizes_attr' => '(max-width: 767px) 50vw, (max-width: 1199px) 33vw, 310px',
            'quality' => 80,
            'placeholder' => woocommerce_placeholder(),
        ]) ?>
        <?php if ($soldOut): ?>
        <span class="bm-product__badge is-out"><?= __('woocommerce::global.Hết hàng') ?></span>
        <?php elseif ($percent): ?>
        <span class="bm-product__badge">-<?= $percent ?>%</span>
        <?php endif; ?>
    </a>
    <a class="bm-product__item--title" href="<?= $link ?>"><?= e($product->title) ?></a>
    <div class="bm-product__item--price"><?= $product->getPriceDisplay() ?></div>
    <div class="bm-product__item--footer">
        <?php if (!$soldOut && !$product->isVariable() && $product->price > 0): ?>
        <button class="bm-btn bm-btn-primary bm-add-to-cart__cta" type="button" quantity="1" product_id="<?= $product->id ?>"><?= __('woocommerce::global.Thêm vào giỏ') ?></button>
        <?php else: ?>
        <a class="bm-btn bm-btn-outline-primary" href="<?= $link ?>"><?= $soldOut || !$product->isVariable() ? __('woocommerce::global.Xem chi tiết') : __('woocommerce::global.Chọn phân loại') ?></a>
        <?php endif; ?>
    </div>
</article>
