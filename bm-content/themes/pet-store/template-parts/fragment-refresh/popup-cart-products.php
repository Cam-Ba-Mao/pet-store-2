<div class="bm-cart-box-products">
    <?php if (!empty($cart['items']) && count($cart['items'])): ?>
        <?php foreach ($cart['items'] as $product): ?>
            <?php get_template_part('template-parts/common/cart-box-products-item', ['product' => $product]); ?>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="product-empty">
            <p><?= __('theme::cart-mini.empty' ); ?></p>
        </div>
    <?php endif; ?>
</div>
