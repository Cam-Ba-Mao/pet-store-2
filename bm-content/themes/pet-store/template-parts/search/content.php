<section class="bm-search">
    <div class="container">
        <div class="bm-page-head">
            <h1><?= $keyword !== '' ? __('theme::home.search_for') . ' “' . e($keyword) . '”' : __('theme::header.search') ?></h1>
        </div>
        <div class="bm-search__form"><?php get_search_form(); ?></div>

        <?php if ($keyword !== '' && $products->isEmpty() && $posts->isEmpty()): ?>
        <div class="bm-empty"><p><?= __('theme::home.search_empty') ?></p></div>
        <?php elseif ($keyword !== ''): ?>
            <?php if ($products->isNotEmpty()): ?>
            <h2 class="bm-search__title"><?= __('theme::home.products') ?></h2>
            <div class="bm-product__list">
                <?php foreach ($products as $product): ?>
                <?php woocommerce_get_template('common/product-item', ['product' => $product]); ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if ($posts->isNotEmpty()): ?>
            <h2 class="bm-search__title"><?= __('theme::post.news') ?></h2>
            <div class="bm-post-grid">
                <?php foreach ($posts as $post): ?>
                <?php get_template_part('template-parts/common/post-card', ['post' => $post]); ?>
                <?php endforeach; ?>
            </div>
            <?php get_template_part('template-parts/common/pagination', ['paginator' => $posts]); ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
