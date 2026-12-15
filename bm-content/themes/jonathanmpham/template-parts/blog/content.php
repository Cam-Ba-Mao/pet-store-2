<section class="bm-category">
    <div class="container">
        <div class="bm-category__head">
            <h1 class="bm-title"><?= $activeCategory['title'] ?? ''; ?></h1>
            <div class="bm-breadcrumb">
                <ul>
                    <li>
                        <a href="<?= home_url(); ?>"><?= __('theme::global.Trang chủ') ?></a>
                    </li>
                    <li>
                        <a class="active" href=""><?= $activeCategory['title'] ?? ''; ?></a>
                    </li>
                </ul>
            </div>
            <div class="bm-category__image">
                <?= responsiveImage(upload_url($activeCategory['thumbnail']), [
                    'alt' => $activeCategory['title'] ?? '',
                    'sizes' => [400, 600, 800, 1000, 1200, 1900],
                    'sizes_attr' => '(max-width: 991px) 92vw, (max-width: 1200px) 572px, (max-width: 1400px) 752px, 932px',
                    'quality' => 80,
                    'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                    'fetchpriority' => 'high',
                    'loading' => false, 
                ]); ?>
            </div>
        </div>
        <div class="bm-editor">
            <?= $activeCategory['description'] ?? ''; ?>
        </div>
        <div class="bm-category__row">
            <?php if(!empty($posts) && count($posts)): ?>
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
                            <h2 class="bm-post-card__title"><?= $post['title']; ?></h2>
                            <div class="is-divider"></div>
                            <p class="bm-post-card__excerpt"><?= \Illuminate\Support\Str::limit(strip_tags($post['excerpt'] ?? $post['content']), 120, ' [...]'); ?></p>
                        </div>
                    </a>
                </article>
                <?php endforeach; ?>
            <?php else: ?>
                <p><?= __('theme::global.Không tìm thấy bài viết nào' ) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>