<?php
$shopUrl = woocommerce_page_url('shop');
$shopPageId = get_page_id_by_template('page-templates/shop');
$title = $activeCategory->title ?? ($shopPageId ? get_the_title($shopPageId) : __('woocommerce::global.Cửa hàng'));
$filtering = array_filter($filters);
?>
<section class="bm-shop">
    <div class="container">
        <div class="bm-page-head">
            <h1><?= e($title) ?></h1>
            <?php if (!empty($activeCategory->description)): ?>
            <div class="bm-page-head__desc"><?= $activeCategory->description ?></div>
            <?php endif; ?>
        </div>
        <?php if ($categories->isNotEmpty()): ?>
        <ul class="bm-chips">
            <li><a class="<?= $activeCategory ? '' : 'active' ?>" href="<?= $shopUrl ?>"><?= __('woocommerce::global.Tất cả') ?></a></li>
            <?php foreach ($categories as $category): ?>
            <li><a class="<?= $activeCategory && $activeCategory->id == $category->id ? 'active' : '' ?>" href="<?= woocommerce_category_url($category) ?>"><?= e($category->title) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <form class="bm-shop__filter" action="<?= current_url() ?>" method="GET">
            <div class="bm-shop__count"><?= __('woocommerce::global.:count sản phẩm', ['count' => $products->total()]) ?></div>
            <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= __('woocommerce::global.Tìm trong cửa hàng') ?>" aria-label="<?= __('woocommerce::global.Tìm trong cửa hàng') ?>">
            <select name="price" aria-label="<?= __('woocommerce::global.Khoảng giá') ?>">
                <option value=""><?= __('woocommerce::global.Mọi mức giá') ?></option>
                <?php foreach ($priceRanges as $value => $label): ?>
                <option value="<?= $value ?>" <?= $filters['price'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <select name="sort" aria-label="<?= __('woocommerce::global.Sắp xếp') ?>">
                <?php foreach (['' => 'Mới nhất', 'price_asc' => 'Giá thấp đến cao', 'price_desc' => 'Giá cao đến thấp', 'name' => 'Tên A - Z'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= __('woocommerce::global.' . $label) ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if ($products->isNotEmpty()): ?>
        <div class="bm-product__list">
            <?php foreach ($products as $product): ?>
            <?php woocommerce_get_template('common/product-item', ['product' => $product]); ?>
            <?php endforeach; ?>
        </div>
        <?php woocommerce_get_template('common/pagination', ['paginator' => $products]); ?>
        <?php else: ?>
        <div class="bm-empty">
            <p><?= __('woocommerce::global.Không có sản phẩm nào phù hợp') ?></p>
            <a class="bm-btn bm-btn-outline-primary" href="<?= $filtering ? current_url() : $shopUrl ?>"><?= $filtering ? __('woocommerce::global.Bỏ bộ lọc') : __('woocommerce::global.Xem tất cả') ?></a>
        </div>
        <?php endif; ?>
    </div>
</section>
