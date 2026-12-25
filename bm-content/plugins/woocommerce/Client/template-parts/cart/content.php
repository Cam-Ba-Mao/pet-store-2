<section class="bm-cart">
    <div class="container">
        <div class="bm-page-head"><h1><?= e($data['title']) ?></h1></div>
        <div id="bm-cart-full-wrapper">
            <?php woocommerce_get_template('fragment-refresh/cart-full', ['products' => $data['products']]); ?>
        </div>
    </div>
</section>
