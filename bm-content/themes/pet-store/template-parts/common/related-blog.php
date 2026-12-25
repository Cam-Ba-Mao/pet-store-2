<?php
    // Lấy dư một bài để vẫn đủ 3 bài khi bỏ bài đang xem
    $posts = get_posts(['posts_per_page' => 4])->where('id', '!=', $exclude ?? 0)->take(3);

    if ($posts->isEmpty()) {
        return;
    }
    $blogUrl = petstore_page_url('blog');
?>
<section class="bm-section">
    <div class="container">
        <div class="bm-section__head">
            <h2 class="bm-title"><?= $title ?></h2>
            <?php if ($blogUrl): ?>
            <a class="bm-section__more" href="<?= $blogUrl ?>"><?= __('theme::home.view_all') ?></a>
            <?php endif; ?>
        </div>
        <div class="bm-post-grid">
            <?php foreach ($posts as $post): ?>
            <?php get_template_part('template-parts/common/post-card', ['post' => $post]); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
