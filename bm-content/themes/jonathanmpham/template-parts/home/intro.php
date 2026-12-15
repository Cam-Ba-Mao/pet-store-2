<h1 style="display: none;"><?= $data['seoTitle']; ?></h1>
<?php if(!empty($data['intro_editor'])): ?>
<section class="bm-intro"> 
    <div class="container">
        <div class="bm-intro__row"> 
            <div class="bm-intro__col"> 
                <div class="bm-editor">
                    <?= $data['intro_editor']; ?>
                </div>
            </div>
            <div class="bm-intro__col">
                <?php if(!empty($data['intro_image'])): ?>
                <div class="bm-intro__image">
                    <?= responsiveImage(upload_url($data['intro_image']), [
                        'alt' => 'intro image',
                        'sizes' => [400, 800, 1200],
                        'sizes_attr' => '(max-width: 768px) 90vw, 361px',
                        'quality' => 60,
                        'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                        'fetchpriority' => 'high',
                        'loading' => false, // Tắt loading lazy cho ảnh LCP
                    ]); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>