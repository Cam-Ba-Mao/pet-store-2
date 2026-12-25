<section class="bm-about-us">
    <div class="container bm-about-us__row <?= empty($data['intro_image']) ? 'is-single' : '' ?>">
        <div>
            <h1><?= e(($data['intro_title'] ?? '') ?: $data['title']) ?></h1>
            <div class="bm-prose"><?= ($data['intro_editor'] ?? '') ?: bm_the_content($data['content'] ?? '') ?></div>
        </div>
        <?php if (!empty($data['intro_image'])): ?>
        <img src="<?= upload_url($data['intro_image']) ?>" alt="">
        <?php endif; ?>
    </div>
</section>
