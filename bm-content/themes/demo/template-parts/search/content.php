<section class="bm-default">
    <div class="container">
        <div class="bm-default__head">
            <h1 class="bm-title"><?= __('theme::global.Kết quả tìm kiếm cho') ?>: <?= htmlentities($keyword) ?></h1>
        </div>
        <div class="bm-default__content">
            <?php if(!empty($posts) && count($posts)): ?>
            <div class="bm-category__row">
                <?php foreach ($posts as $post): ?>
                <!-- Thẻ bài viết (Post Card)-->
                <article class="bm-post-card">
                    <a href="<?= get_post_link($post['id']); ?>">
                        <div class="bm-post-card__thumb">
                            <?= responsiveImage(upload_url($post['thumbnail']), [
                                'alt' => e($post['title']),
                                'sizes' => [300, 500, 800, 1000],
                                'sizes_attr' => '(max-width: 767px) 90vw, (max-width: 991px) 210px, (max-width: 1280px) 350px, 410px',
                                'quality' => 80,
                                'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                            ]); ?>
                        </div>
                        <div class="bm-post-card__content">
                            <div class="bm-post-card__title"><?= $post->title ?></div>
                            <div class="is-divider"></div>
                            <div class="bm-post-card__excerpt"><?= Str::limit(strip_tags($post->content), 100) ?></div>
                        </div>
                    </a>
                </article>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <p><?= __('theme::global.Không tìm thấy bài viết nào') ?></p>
            <?php endif; ?>
            <div class="bm-pagination">
                <?php get_template_part('template-parts/common/pagination', ['paginator' => $posts]); ?>
            </div>
        </div>
    </div>
</section>