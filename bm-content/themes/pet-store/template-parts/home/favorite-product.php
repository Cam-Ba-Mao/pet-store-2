<?php if ($products->isEmpty()) return; ?>
<section class="bm-home-products bm-section">
    <div class="container">
        <div class="bm-section__head">
            <h2 class="bm-title"><?= __('theme::home.most_favorite_products_label') ?></h2>
            <a class="bm-section__more" href="<?= woocommerce_page_url('shop') ?>"><?= __('theme::home.view_all') ?></a>
        </div>
        <div class="bm-product__list">
            <?php foreach ($products as $product): ?>
            <?php woocommerce_get_template('common/product-item', ['product' => $product]); ?>
            <?php endforeach; ?>
        </div>
        <?php if ($products->hasMorePages()): ?>
        <div class="bm-load-more">
            <button class="bm-btn bm-btn-outline-primary bm-load-more-favorite-product" type="button" data-page="1"><?= __('theme::home.see_more') ?></button>
        </div>
        <?php endif; ?>
    </div>
</section>
