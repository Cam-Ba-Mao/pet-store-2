<?php
    // dd(is_page_template('page-templates/blog'));
    // dd(is_category());
    $postCategoryBase = get_option('category_base') ?: 'category'; // ví dụ: 'danh-muc'
    $lang = frontend_locale();
?>
<section class="bm-blog">
    <div class="container">
        <div class="bm-blog__intro">
            <?php if ($activeCategory): ?>
                <h2 class="bm-title" data-aos="fade-down" data-aos-duration="600" data-aos-delay="100">
                    <?= e($activeCategory->title) ?>
                </h2>
            <?php else: ?>
                <h2 class="bm-title" data-aos="fade-down" data-aos-duration="600" data-aos-delay="100">
                    <?= e($data['title'] ?? 'Tin tức') ?>
                </h2>
            <?php endif; ?>

            <div class="bm-blog-product-filter">
                <div class="bm-dropdown">
                    <!-- Hiển thị tên danh mục hiện tại -->
                    <button class="bm-dropdown-toggle" type="button">
                        <span><?= $activeCategory->title ?? __('theme::post.news_categories' ) ?></span>
                    </button>                                    
                    <ul class="bm-dropdown-menu">
                        <li>
                            <a class="bm-dropdown-item <?= !$activeCategory ? 'active' : '' ?>" href="<?= $linkPage; ?>"> <?= __('theme::post.all_news' ) ?></a>
                        </li>
                        <?php foreach ($categories as $category): ?>
                            <?php
                                // 🔥 Thêm prefix ngôn ngữ nếu không phải tiếng Việt
                                $prefix = ($lang !== 'vi') ? $lang . '/' : '';
                            ?>
                            <li>
                                <a class="bm-dropdown-item <?= $activeCategory && $activeCategory->id == $category->id ? 'active' : '' ?>"
                                   href="<?= url($prefix . $postCategoryBase . '/' . $category->slug); ?>">
                                    <?= $category->title ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <div class="bm-blog__list">
            <?php if(!empty($posts) && count($posts)): ?>
                <?php foreach ($posts as $post): ?>
                <a class="bm-blog__item" href="<?= get_post_link($post['id']); ?>">
                    <div class="bm-blog__item--image bm-img-drop">
                        <img src="<?= upload_url($post['thumbnail']) ?>" alt="<?= $post['title'] ?>">
                    </div>
                    <div class="bm-blog__item--date"><?= $post['created_at']->format('d/m/Y') ?></div>
                    <h3 class="bm-blog__item--title"><?= $post['title'] ?></h3>
                    <div class="bm-blog__item--desc"><?= Str::limit(strip_tags($post['excerpt']), 100) ?></div>
                </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p><?= __('theme::post.no_posts_found' ) ?></p>
            <?php endif; ?>
        </div>
        <div class="bm-pagination">
            <?php get_template_part('template-parts/common/pagination', ['paginator' => $posts]); ?>
        </div>
    </div>
</section>