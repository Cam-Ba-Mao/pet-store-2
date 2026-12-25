<?php
    $category = get_primary_category($post->id);
    $blogUrl = petstore_page_url('blog');

    // Mục lục do plugin bm-toc tạo
    $content = $post->content;
    $toc = '';
    if (function_exists('settingHeadingID') && function_exists('getToc')) {
        $content = settingHeadingID($content);
        $toc = getToc($content);
    }
?>
<script>
    // Dữ liệu cho form bình luận
    var is_vote = 1, post_id = <?= (int) $post->id ?>, post_slug = <?= json_encode($post->slug) ?>, post_type = "post";
</script>
<article class="bm-blog-single">
    <div class="container bm-blog-single__layout">
        <div>
            <nav class="bm-breadcrumb" style="padding-top:0">
                <ul>
                    <li><a href="<?= home_url() ?>"><?= __('theme::header.home') ?></a></li>
                    <?php if ($blogUrl): ?>
                    <li><a href="<?= $blogUrl ?>"><?= __('theme::post.news') ?></a></li>
                    <?php endif; ?>
                    <?php if (!empty($category->id)): ?>
                    <li><a href="<?= $category->url ?>"><?= e($category->title) ?></a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <h1 style="margin-top:12px"><?= e($post->title) ?></h1>
            <div class="bm-blog-single__meta">
                <time datetime="<?= $post->created_at->toDateString() ?>"><?= $post->created_at->format('d/m/Y') ?></time>
                <?php if ($post->author): ?>
                <span><?= __('theme::post.posted_by') ?> <?= e($post->author->display_name) ?></span>
                <?php endif; ?>
            </div>
            <?php if ($post->thumbnail): ?>
            <div class="bm-blog-single__banner">
                <?= responsiveImage(upload_url($post->thumbnail), [
                    'alt' => e($post->title),
                    'sizes' => [480, 768, 1024, 1440],
                    'sizes_attr' => '(max-width: 991px) 100vw, 870px',
                    'quality' => 80,
                    'loading' => 'eager',
                    'fetchpriority' => 'high',
                ]) ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($toc)): ?>
            <details class="bm-toc d-lg-none">
                <summary class="toc-title"><?= __('theme::post.toc_label') ?></summary>
                <?= $toc ?>
            </details>
            <?php endif; ?>
            <div class="bm-blog-single__content bm-prose"><?= bm_the_content($content) ?></div>
            <?php get_template_part('template-parts/comment/content', [
                'comments' => get_comments(['post_id' => $post->id]),
                'post_id' => $post->id,
                'post_slug' => $post->slug,
                'post_type' => 'post',
            ]); ?>
        </div>
        <aside class="bm-blog-single__side">
            <?php if (!empty($toc)): ?>
            <div class="bm-toc d-none d-lg-block">
                <div class="toc-title"><?= __('theme::post.toc_label') ?></div>
                <?= $toc ?>
            </div>
            <?php endif; ?>
            <?php if ($socials = petstore_socials()): ?>
            <div class="bm-blog-single__follow">
                <h2><?= __('theme::post.follow_us') ?></h2>
                <div>
                    <?php foreach ($socials as $social): ?>
                    <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener" aria-label="<?= $social['label'] ?>"><?= petstore_icon($social['icon']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </aside>
    </div>
</article>
