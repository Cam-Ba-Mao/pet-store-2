<?php if(!empty($data['banner_slider']) && is_array($data['banner_slider'])): ?>
<section class="bm-hero">
    <div class="container">
        <div class="bm-hero__list swiper">
            <div class="swiper-wrapper">
                <?php foreach ($data['banner_slider'] as $index => $item): ?>
                <div class="swiper-slide bm-hero__item">
                    <a href="<?= $item['url'] ?? ''; ?>" aria-label="banner_<?= $index + 1; ?>">
                        <?= responsiveImage(upload_url($item['image']), [
                            'alt' => $item['title'] ?? '',
                            'sizes' => [480, 768, 1296, 1440],
                            'sizes_attr' => '(max-width: 768px) 100vw, 1296px',
                            'quality' => 75,
                            'webp' => true,
                            'loading' => $index === 0 ? 'eager' : 'lazy',
                            'fetchpriority' => $index === 0 ? 'high' : 'auto',
                            'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                        ]) ?>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="bm-hero__pagination swiper-pagination"></div>
        </div>
    </div>
</section>
<?php endif; ?>
