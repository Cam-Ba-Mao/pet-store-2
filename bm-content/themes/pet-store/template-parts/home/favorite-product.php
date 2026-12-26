<section class="bm-product">
    <div class="container">
        <h2 class="bm-title bm-title__medium"><?= __('theme::home.most_favorite_products_label' )?></h2>
        <div class="bm-product__list">
            <?php
                $products = $data['favorite_products'] ?? [];
                foreach ($products as $product):
                    get_template_part('template-parts/common/product-item', ['product' => $product]);
                endforeach;
            ?>
        </div>
        <?php if (!empty($data['has_more_favorite_products'])): ?>
        <div class="bm-load-more">
            <a class="bm-btn bm-btn-outline-primary bm-load-more-favorite-product"
                href="#"
                data-page="1">
                <?= __('theme::home.see_more' )?>
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>
