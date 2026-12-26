<?php
    $products = $data['products'];
?>
<section class="bm-cart">
    <div class="container">
        <div class="bm-cart__wrap">
            <div class="bm-cart__header">
                <h1 class="bm-title"><?= $data['title']; ?></h1>
            </div>
            <div id="bm-cart-full-wrapper">
                <?php woocommerce_get_template('fragment-refresh/cart-full', ['products' => $products]); ?>
            </div>
        </div>
    </div>
</section>