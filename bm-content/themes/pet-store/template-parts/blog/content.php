<section class="bm-blog <?= $posts->currentPage() === 1 && $posts->count() !== 2 ? 'has-lead' : '' ?>">
    <div class="container">
        <div class="bm-page-head">
            <h1><?= e($title) ?></h1>
        </div>
        <?php if ($categories->isNotEmpty()): ?>
        <ul class="bm-chips bm-blog__filter">
            <?php if ($blogUrl): ?>
            <li><a class="<?= !$activeCategory ? 'active' : '' ?>" href="<?= $blogUrl ?>"><?= __('theme::post.all_news') ?></a></li>
            <?php endif; ?>
            <?php foreach ($categories as $category): ?>
            <li><a class="<?= $activeCategory && $activeCategory->id == $category->id ? 'active' : '' ?>" href="<?= get_category_link($category) ?>"><?= e($category->title) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ($posts->isNotEmpty()): ?>
        <div class="bm-post-grid">
            <?php foreach ($posts as $post): ?>
            <?php get_template_part('template-parts/common/post-card', ['post' => $post]); ?>
            <?php endforeach; ?>
        </div>
        <?php get_template_part('template-parts/common/pagination', ['paginator' => $posts]); ?>
        <?php else: ?>
        <div class="bm-empty"><p><?= __('theme::post.no_posts_found') ?></p></div>
        <?php endif; ?>
    </div>
</section>
