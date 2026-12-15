<?php 
    $currentLang = frontend_locale();
    $option = get_fields('option', 'general-settings');
    $post = get_post();
    // dd($post);
?>
<section class="bm-single">
    <div class="container">
        <div class="bm-single__row">
            <div class="bm-single__col">
                <div class="bm-single__head">
                    <div class="bm-single__head--category">
                        <?php 
                            // Truyền ID bài viết hiện tại vào hàm để lấy object category
                            $postId = is_array($post) ? ($post['id'] ?? null) : ($post->id ?? null);
                            $categories = get_post_categories($postId); 
                        ?>

                        <?php if ($categories->isNotEmpty()): ?>
                            <?php foreach ($categories as $index => $category): ?>
                                <a href="<?= $category->url; ?>" rel="category tag">
                                    <?= e($category->title ?? $category->name); ?>
                                </a><?= $index < count($categories) - 1 ? ', ' : '' ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span><?= __('Chưa có chuyên mục') ?></span>
                        <?php endif; ?>
                    </div>
                    <h1 class="bm-title"><?= $post->title ?></h1>
                    <div class="is-divider"></div>
                    <!-- <div class="bm-article-author">
                        <div class="bm-article-author__date"><?= __('theme::global.Đăng tải vào') ?> <?= $post['created_at']->format('d/m/Y') ?></div>
                        <div class="bm-article-author__name"><?= __('theme::global.bởi') ?> <?= $post->author->display_name; ?> </div>
                    </div> -->
                    <div class="bm-single__head--image">
                        <?= responsiveImage(upload_url($post['thumbnail']), [
                            'alt' => $post->title,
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
                    <?= bm_the_content($post->content); ?>
                </div>
                <?php get_template_part('template-parts/common/subscribe-section'); ?>
                <div class="post-share">
                    <div class="is-divider medium"></div>
                    <div class="post-share__social">
                        <ul>
                            <li> <a class="facebook" href="https://www.facebook.com/sharer.php?u=<?= get_post_link($post['id']); ?>" data-label="Facebook" onclick="window.open(this.href,this.title,'width=500,height=500,top=300px,left=300px');  return false;" rel="noopener noreferrer nofollow" target="_blank" aria-label="Share on Facebook"><i class="fa-brands fa-facebook-f"></i></a></li>
                            <li> <a class="twitter" href="https://twitter.com/share?url=<?= get_post_link($post['id']); ?>" onclick="window.open(this.href,this.title,'width=500,height=500,top=300px,left=300px');  return false;" rel="noopener noreferrer nofollow" target="_blank" aria-label="Share on Twitter"><i class="fa-brands fa-twitter"></i></a></li>
                            <li> <a class="email" href="mailto:enteryour@addresshere.com?subject=Kh%C3%A1m%20ph%C3%A1%20b%E1%BA%A3n%20th%C3%A2n%20%28Self-discovery%29%3A%20H%C3%A0nh%20tr%C3%ACnh%20t%C3%ACm%20ki%E1%BA%BFm%20b%E1%BA%A3n%20th%E1%BB%83&amp;amp;body=Check%20this%20out:%20<?= get_post_link($post['id']); ?>" rel="nofollow" aria-label="Email to a Friend"><i class="fa-regular fa-envelope"></i></a></li>
                            <li> <a class="pinterest" href="https://pinterest.com/pin/create/button/?url=<?= get_post_link($post['id']); ?>&amp;amp;media=https://jonathanmpham.com/wp-content/uploads/2024/01/self-discovery.jpg&amp;amp;description=Kh%C3%A1m%20ph%C3%A1%20b%E1%BA%A3n%20th%C3%A2n%20%28Self-discovery%29%3A%20H%C3%A0nh%20tr%C3%ACnh%20t%C3%ACm%20ki%E1%BA%BFm%20b%E1%BA%A3n%20th%E1%BB%83" onclick="window.open(this.href,this.title,'width=500,height=500,top=300px,left=300px');  return false;" rel="noopener noreferrer nofollow" target="_blank" aria-label="Pin on Pinterest"><i class="fa-brands fa-pinterest"></i></a></li>
                            <li> <a class="linkedin" href="https://www.linkedin.com/shareArticle?mini=true&amp;amp;url=<?= get_post_link($post['id']); ?>&amp;amp;title=Kh%C3%A1m%20ph%C3%A1%20b%E1%BA%A3n%20th%C3%A2n%20%28Self-discovery%29%3A%20H%C3%A0nh%20tr%C3%ACnh%20t%C3%ACm%20ki%E1%BA%BFm%20b%E1%BA%A3n%20th%E1%BB%83" onclick="window.open(this.href,this.title,'width=500,height=500,top=300px,left=300px');  return false;" rel="noopener noreferrer nofollow" target="_blank" aria-label="Share on LinkedIn"><i class="fa-brands fa-linkedin"></i></a></li>
                        </ul>
                    </div>
                </div>
                <!-- BỔ SUNG: Section entry-meta ở đây -->
                <div class="bm-single__footer">
                    <?php 
                        $postId = is_array($post) ? ($post['id'] ?? null) : ($post->id ?? null);
                        $postTitle = is_array($post) ? ($post['title'] ?? '') : ($post->title ?? '');
                        $postPermalink = get_post_link($postId);

                        // Lấy Categories & Tags của bài viết
                        $categories = get_post_categories($postId); 
                        $tags = get_post_tags($postId); // Hoặc hàm lấy tag tương ứng trong hệ thống của bạn
                    ?>

                    <?= __('theme::global.Bài viết này được đăng trong') ?> 
                    <?php if (!empty($categories) && $categories->isNotEmpty()): ?>
                        <?php foreach ($categories as $index => $category): ?>
                            <a href="<?= $category->url; ?>" rel="category tag">
                                <?= e($category->title ?? $category->name); ?>
                            </a><?= $index < count($categories) - 1 ? ', ' : '' ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span><?= __('theme::global.Chưa có chuyên mục') ?></span>
                    <?php endif; ?>

                    <?php if (!empty($tags) && $tags->isNotEmpty()): ?>
                        <?= __('theme::global.và thẻ') ?> 
                        <?php foreach ($tags as $index => $tag): ?>
                            <a href="<?= $tag->url ?? '#'; ?>" rel="tag">
                                <?= e($tag->title ?? $tag->name); ?>
                            </a><?= $index < count($tags) - 1 ? ', ' : '' ?>
                        <?php endforeach; ?>
                    <?php endif; ?>. 

                    <?= __('theme::global.Lưu lại') ?> 
                    <a href="<?= $postPermalink; ?>" title="Permalink to <?= e($postTitle); ?>" rel="bookmark">
                        <?= __('theme::global.đường dẫn') ?>
                    </a>.
                </div>
                <!-- END: Section entry-meta -->
                <div class="bm-author-box">
                    <div class="bm-author-box__row">
                        <div class="bm-author-box__image">
                            <?= responsiveImage(upload_url($post->author->avatar), [
                                'alt' => 'jonathan',
                                'sizes' => [90],
                                'sizes_attr' => '100vw',
                                'quality' => 80,
                                'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                            ]); ?>
                        </div>
                        <div class="bm-author-box__wrap">
                            <div class="bm-author-box__name"><?= $post->author->display_name; ?></div>
                            <div class="bm-author-box__desc">
                                <?php
                                    // 1. Xác định meta key dựa theo ngôn ngữ hiện tại
                                    $defaultLang = function_exists('pll_get_languages_data') ? (pll_get_languages_data()['default_code'] ?? 'vi') : 'vi';
                                    
                                    $metaKey = ($currentLang === $defaultLang) ? 'description' : 'description_' . $currentLang;

                                    // 2. Lấy giá trị ra hiển thị
                                    $authorDesc = get_user_meta($post->author->id, $metaKey, true);

                                    // Kháng lỗi: Nếu ngôn ngữ phụ bị rỗng, tự động lùi về hiển thị ngôn ngữ gốc (Fallback)
                                    if (empty($authorDesc) && $currentLang !== $defaultLang) {
                                        $authorDesc = get_user_meta($post->author->id, 'description', true);
                                    }

                                    echo e($authorDesc);
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- <div class="bm-navigation-post">
                    <div class="bm-navigation-post__prev">
                        <?php if (!empty($post->prev_post)): ?>
                            <a href="<?= get_post_link($post->prev_post->id); ?>" rel="prev">
                                <i class="fa-solid fa-angle-left"></i> 
                                <?= e($post->prev_post->title); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="bm-navigation-post__next">
                        <?php if (!empty($post->next_post)): ?>
                            <a href="<?= get_post_link($post->next_post->id); ?>" rel="next">
                                <?= e($post->next_post->title); ?> 
                                <i class="fa-solid fa-angle-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div> -->
            </div>
            <div class="bm-single__col">
                <div class="bm-single__inner">
                    <?php get_template_part('template-parts/blog-single/related-blog'); ?>
                    <div class="bm-single-subscribe">
                        <?php if (!empty($option['subscribe_link_'. $currentLang])): ?>
                            <a class="bm-btn bm-btn-primary" 
                            href="<?= $option['subscribe_link_'. $currentLang]['url'] ?? '#' ?>" 
                            target="<?= $option['subscribe_link_'. $currentLang]['target'] ?? '_self' ?>">
                            <?= $option['subscribe_link_'. $currentLang]['title'] ?? 'Đăng ký nhận tin' ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>