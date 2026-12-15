<div class="bm-featured">
    <h2 class="bm-title"><?= __('theme::global.Bài viết khác' )?></h2>
    <?php
        $posts = get_posts([
            'paginate' => true,
            'posts_per_page' => 3,
        ]);
    ?>
    <?php foreach($posts as $post) :?>
    <!-- Thẻ bài viết (Post Card)-->
    <article class="bm-post-card">
        <a href="<?= get_post_link($post['id']); ?>">
            <div class="bm-post-card__thumb">
                <?= responsiveImage(upload_url($post['thumbnail']), [
                    'alt' => e($post['title']),
                    'sizes' => [300, 600, 800, 1400],
                    'sizes_attr' => '(max-width: 991px) 92vw, 300px',
                    'quality' => 80,
                    'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                ]); ?>
                <!-- Chỉ hiển thị khối ngày tháng nếu showDate = true-->
                <div class="bm-post-card__date">
                    <span class="bm-post-card__day"><?= $post['created_at']->format('d'); ?></span>
                    <span class="bm-post-card__month"><?= $post['created_at']->format('m'); ?></span>
                </div>
            </div>
            <div class="bm-post-card__content">
                <div class="bm-post-card__title"><?= $post['title']; ?></div>
                <div class="is-divider"></div>
                <div class="bm-post-card__excerpt"><?= \Illuminate\Support\Str::limit(strip_tags($post['excerpt'] ?? $post['content']), 120, ' [...]'); ?></div>
            </div>
        </a>
    </article>
    <?php endforeach; ?>
</div>