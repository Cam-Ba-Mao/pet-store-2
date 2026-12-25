<?php
    $slides = [];
    foreach (is_array($data['banner_slider'] ?? null) ? $data['banner_slider'] : [] as $item) {
        if (!empty($item['image'])) {
            $slides[] = ['image' => upload_url($item['image']), 'url' => $item['url'] ?? '', 'title' => $item['title'] ?? ''];
        }
    }

    // Trang chủ chưa chọn banner nào thì dùng banner có sẵn của giao diện
    if (!$slides) {
        for ($i = 1; $i <= 4; $i++) {
            $slides[] = [
                'image' => petstore_dist("images/home/hero-slider-$i.webp"),
                'url' => petstore_has_shop() ? woocommerce_page_url('shop') : '',
                'title' => '',
            ];
        }
    }
?>
<section class="bm-hero">
    <div class="container">
        <h1 class="visually-hidden"><?= e(get_option('blogname')) ?></h1>
        <div class="bm-hero__list swiper">
            <div class="swiper-wrapper">
                <?php foreach ($slides as $index => $slide): ?>
                <?php $tag = $slide['url'] ? 'a' : 'div'; ?>
                <div class="swiper-slide bm-hero__item">
                    <<?= $tag ?><?= $slide['url'] ? ' href="' . e($slide['url']) . '"' : '' ?>>
                        <?= responsiveImage($slide['image'], [
                            'alt' => e($slide['title'] ?: 'Banner ' . ($index + 1)),
                            'sizes' => [480, 768, 1296, 1920],
                            'sizes_attr' => '(max-width: 1312px) 100vw, 1264px',
                            'quality' => 80,
                            'loading' => $index === 0 ? 'eager' : 'lazy',
                            'fetchpriority' => $index === 0 ? 'high' : 'auto',
                        ]) ?>
                    </<?= $tag ?>>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="bm-hero__pagination swiper-pagination"></div>
        </div>
    </div>
</section>
