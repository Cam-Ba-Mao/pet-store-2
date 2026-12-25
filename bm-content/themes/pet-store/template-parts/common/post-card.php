<a class="bm-post-card" href="<?= get_post_link($post->id) ?>">
    <div class="bm-post-card__image bm-img-drop">
        <?php if ($post->thumbnail): ?>
        <?= responsiveImage(upload_url($post->thumbnail), [
            'alt' => '',
            'sizes' => [480, 768, 1024],
            'sizes_attr' => '(max-width: 639px) 100vw, (max-width: 991px) 50vw, 416px',
            'quality' => 78,
        ]) ?>
        <?php endif; ?>
    </div>
    <div class="bm-post-card__date"><?= $post->created_at->format('d/m/Y') ?></div>
    <h3 class="bm-post-card__title"><?= e($post->title) ?></h3>
    <p class="bm-post-card__desc"><?= e(Str::limit(trim(html_entity_decode(strip_tags($post->excerpt ?: $post->content))), 160)) ?></p>
</a>
