<section class="bm-general">
    <div class="container">
        <div class="bm-page-head"><h1><?= e($page['title']) ?></h1></div>
        <div class="bm-prose"><?= bm_the_content($page['content'] ?? '') ?></div>
    </div>
</section>
