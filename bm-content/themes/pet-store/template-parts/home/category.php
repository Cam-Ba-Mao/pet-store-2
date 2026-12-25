<?php
    use BmContent\Plugins\Woocommerce\Models\ProductCategoryModel;

    $selected = array_filter((array) ($data['category_select'] ?? []));

    // Trang chủ chưa chọn danh mục thì lấy các danh mục có ảnh đại diện
    $categories = $selected
        ? ProductCategoryModel::whereIn('id', $selected)->get()
        : ProductCategoryModel::inLang(frontend_locale())->whereNotNull('thumbnail')->where('thumbnail', '!=', '')->limit(3)->get();

    if ($categories->isEmpty()) {
        return;
    }
?>
<section class="bm-category bm-section" id="bm-category">
    <div class="container">
        <div class="bm-section__head">
            <h2 class="bm-title"><?= e(($data['category_title'] ?? '') ?: __('theme::home.categories')) ?></h2>
        </div>
        <div class="bm-category__row">
            <?php foreach ($categories as $category): ?>
            <a class="bm-category__item" href="<?= woocommerce_category_url($category) ?>">
                <?= responsiveImage(upload_url($category->thumbnail), [
                    'alt' => '',
                    'sizes' => [480, 768, 1024],
                    'sizes_attr' => '(max-width: 767px) 100vw, 416px',
                    'quality' => 80,
                ]) ?>
                <div class="bm-category__caption">
                    <h3 class="bm-category__name" style="color:inherit"><?= e($category->title) ?></h3>
                    <span class="bm-category__link"><?= __('theme::home.view_products') ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
