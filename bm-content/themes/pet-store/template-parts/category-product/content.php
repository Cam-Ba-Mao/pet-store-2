<?php
    // dd(is_category());
    $productCategoryBase = get_option('product_category_base') ?: 'product-category'; // ví dụ: 'danh-muc-san-pham'
?>
<section class="bm-category-product">
    <div class="container">
        <h1 class="bm-title text-center">Danh mục sản phẩm</h1>
        <div class="bm-category-product__filter">
            <div class="bm-blog-product-filter">
                <div class="bm-dropdown">
                    <button class="bm-dropdown-toggle" type="button">
                        <span><?= $activeCategory->title ?? 'Danh mục sản phẩm' ?></span>
                    </button>                                    
                    <ul class="bm-dropdown-menu">
                        <?php foreach ($categories as $category): ?>
                            <li>
                                <a class="bm-dropdown-item <?= $activeCategory && $activeCategory->id == $category->id ? 'active' : '' ?>" href="<?= url($productCategoryBase.'/'.$category->slug); ?>">
                                    <?= $category->title ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <div class="bm-product__list">
            <?php foreach($products as $product) : ?>
                <?php get_template_part('template-parts/common/product-item', ['product' => $product]); ?>
            <?php endforeach; ?>
        </div>
        <div class="bm-pagination">
            <?php get_template_part('template-parts/common/pagination', ['paginator' => $products]); ?>
        </div>
    </div>
</section>