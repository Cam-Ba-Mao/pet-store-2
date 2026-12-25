<?php if ($products->isEmpty()) return; ?>
<section class="bm-product-related bm-section">
    <div class="container">
        <div class="bm-section__head">
            <h2 class="bm-title"><?= __('woocommerce::global.Sản phẩm tương tự') ?></h2>
            <div class="bm-product-related__arrow">
                <button class="bm-product-related__arrow--prev" type="button" aria-label="<?= __('woocommerce::global.Trước') ?>">‹</button>
                <button class="bm-product-related__arrow--next" type="button" aria-label="<?= __('woocommerce::global.Sau') ?>">›</button>
            </div>
        </div>
        <div class="bm-product-related__list swiper">
            <div class="swiper-wrapper">
                <?php foreach ($products as $product): ?>
                <div class="swiper-slide"><?php woocommerce_get_template('common/product-item', ['product' => $product]); ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
