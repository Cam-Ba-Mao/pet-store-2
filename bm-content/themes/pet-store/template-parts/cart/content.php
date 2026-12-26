<?php $products = $data['products']; ?>
<section class="bm-cart">
    <?php get_template_part('template-parts/fragment-refresh/cart-full', ['products' => $products]); ?>
</section>