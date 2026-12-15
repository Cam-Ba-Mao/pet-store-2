<?php
    $product = $data['product'] ?? null;

    if (!$product) {
        return;
    }
?>
<div class="bm-product__item"> 
    <div class="bm-product__item--header">
        <a class="bm-product__item--image bm-img-drop-contain <?= $product->isOutOfStock() ? 'out-of-stock' : '' ?>" href="<?= get_product_link($product->id) ?>" href="#">
            <?= responsiveImage(upload_url($product->thumbnail), [
                'alt' => e($product->title),
                'sizes' => [360, 480, 768, 1024], // Tạo 4 phiên bản
                'sizes_attr' => '(max-width: 480px) 100vw, (max-width: 1024px) 768px, 306px', // Trình duyệt sẽ chọn ảnh gần nhất
                'class' => 'img-favorite-product',
                'quality' => 80,
                'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
            ]); ?>
        </a>
    </div>
    <a class="bm-product__item--body" href="<?= get_product_link($product->id) ?>">
        <div class="bm-product__item--title"><?= e($product->title) ?></div>
        <div class="bm-product__item--price">
            <?= $product->getPriceDisplay() ?>
        </div>
    </a>
    <div class="bm-product__item--footer">
        <?php if ($product->isOutOfStock()): ?>
            <a class="bm-btn bm-btn-primary" href="<?= get_product_link($product->id) ?>"><?= __('woocommerce::global.Hết hàng' )?></a>
        <?php elseif ($product->isVariable()): ?>
            <a class="bm-btn bm-btn-primary" href="<?= get_product_link($product->id) ?>"><?= __('woocommerce::global.Xem chi tiết' )?></a>
        <?php else: ?>
            <?php woocommerce_get_template('common/bm-add-to-cart', ['product' => $product]); ?>
        <?php endif; ?>
    </div>
</div>