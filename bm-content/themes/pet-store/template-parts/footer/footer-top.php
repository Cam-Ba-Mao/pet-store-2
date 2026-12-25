<div class="bm-footer-dogs" aria-hidden="true">
    <div class="container">
        <?php for ($i = 1; $i <= 8; $i++): ?>
        <?= responsiveImage(petstore_dist("images/footer/dog$i.png"), [
            'sizes' => [150],
            'sizes_attr' => '112px',
            'quality' => 80,
        ]) ?>
        <?php endfor; ?>
    </div>
</div>
