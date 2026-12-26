<?php if(!empty($data['policy_items']) && is_array($data['policy_items'])): ?>
<section class="bm-policy">
    <div class="container">
        <div class="bm-policy__row">
            <?php foreach ($data['policy_items'] as $key => $policy) : ?>
            <div class="bm-policy__item">
                <?php if(!empty($policy['image'])): ?>
                <div class="bm-policy__item--img">
                    <?= responsiveImage(upload_url($policy['image']), [
                        'alt' => $policy['title'],
                        'sizes' => [60, 120],
                        'sizes_attr' => '(max-width: 480px) 50vw, 60px',
                        'quality' => 90,
                        'webp' => true,
                        'fetchpriority' => 'auto',
                        'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                    ]) ?>
                </div>
                <?php endif; ?>
                <div class="bm-policy__item--inner">
                    <span><?= $policy['title'] ?? ''; ?></span>
                    <p><?= $policy['description'] ?? ''; ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>