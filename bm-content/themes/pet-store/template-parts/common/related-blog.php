<section class="bm-related-blog">
    <div class="container">
        <div class="bm-related-blog__wrap">
            <h2 class="bm-title bm-title__medium"><?= __('theme::home.other_articles' )?></h2>
            <?php if(!empty($page['template']) == "home"): ?>
            <a href="<?= URL::to('/blog') ?>">Xem thêm </a>
            <?php endif; ?>
        </div>
        <div class="bm-related-blog__inner">
            <div class="bm-related-blog__list swiper">
                <div class="swiper-wrapper">
                    <?php
                        $posts = get_posts([
                            'paginate' => true,
                            'posts_per_page' => 10,
                        ]);
                    ?>
                    <?php foreach($posts as $post) :?>
                    <div class="swiper-slide bm-related-blog__item">
                        <a class="bm-related-blog__item--inner" href="<?= get_post_link($post['id']); ?>">
                            <div class="bm-related-blog__item--image bm-img-drop">
                                <?= responsiveImage(upload_url($post['thumbnail']), [
                                    'alt' => e($post['title']),
                                    'sizes' => [360, 480, 768, 1024], // Tạo 4 phiên bản
                                    'sizes_attr' => '(max-width: 480px) 100vw, (max-width: 1024px) 768px, 416px', // Trình duyệt sẽ chọn ảnh gần nhất
                                    'class' => 'img-related-blog',
                                    'quality' => 75,
                                    'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                                ]); ?>
                            </div>
                            <div class="bm-related-blog__item--date"><?= $post['created_at']->format('d/m/Y') ?></div>
                            <h3 class="bm-related-blog__item--title"><?= $post['title']; ?></h3>
                            <div class="bm-related-blog__item--desc"><?= $post['excerpt']; ?></div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="bm-related-blog-arrow bm-swiper-arrow bm-swiper-next"></div>
            <div class="bm-related-blog-arrow bm-swiper-arrow bm-swiper-prev"></div>
        </div>
    </div>
</section>