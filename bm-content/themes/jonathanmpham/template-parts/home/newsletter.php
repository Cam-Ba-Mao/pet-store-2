<?php if(!empty($data['newsletter_title'])): ?>
<section class="bm-newsletter">
    <div class="container"> 
        <h2 class="bm-title"><?= $data['newsletter_title']; ?></h2>
        <div class="bm-newsletter__row"> 
            <div class="bm-newsletter__col"> 
                <div class="bm-newsletter__image anim-img">
                    <?= responsiveImage(upload_url($data['newsletter_image']), [
                        'alt' => 'avatar',
                        'sizes' => [242, 332, 452, 542, 632],
                        'sizes_attr' => '(max-width: 575px) 100vw, (max-width: 767px) 242px, (max-width: 991px) 332px, (max-width: 1199px) 452px, (max-width: 1399px) 542px, 632px',
                        'quality' => 80,
                        'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                    ]); ?>
                </div>
            </div>
            <div class="bm-newsletter__col"> 
                <div class="bm-editor"> 
                    <?= $data['newsletter_editor'] ?? ''; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>