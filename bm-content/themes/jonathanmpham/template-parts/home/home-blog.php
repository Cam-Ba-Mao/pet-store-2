<?php 
use BmAdmin\Modules\Post\Models\PostModel;

$categoryGroups = [];

for ($i = 1; $i <= 3; $i++) {
    // Lúc này biến này bản chất là mảng các Post ID đã chọn từ Admin
    $selectedPostIds = $data["category_select_$i"] ?? []; 
    $groupTitle = $data["category_select_title_$i"] ?? '';

    if (!empty($groupTitle) && !empty($selectedPostIds)) {
        
        // Truy vấn thẳng các bài viết có ID nằm trong danh sách được chọn
        $posts = PostModel::where('status', 'publish')
            ->whereIn('id', $selectedPostIds) // Lọc thẳng theo ID bài viết
            ->get();

        $categoryGroups[] = [
            'title' => $groupTitle,
            'posts' => $posts
        ];
    }
}
?>

<?php if(!empty($data['category_title']) && !empty($categoryGroups)): ?>
<section class="bm-home-blog">
    <div class="container">
        <h2 class="bm-title"><?= $data['category_title']; ?></h2>
        
        <?php foreach($categoryGroups as $group): ?>
            <?php if($group['posts']->isNotEmpty()): ?>
                <div class="bm-home-blog__category">
                    <h3 class="bm-home-blog__category-title bm-title"><?= $group['title']; ?></h3>
                    
                    <div class="bm-home-blog__grid">
                        <?php foreach($group['posts'] as $post): ?>
                            <article class="bm-post-card">
                                <a href="<?= get_post_link($post->id); ?>">
                                    <div class="bm-post-card__thumb">
                                        <?= responsiveImage(upload_url($post->thumbnail), [
                                            'alt' => $post->title,
                                            'sizes' => [300, 500, 800, 1000],
                                            'sizes_attr' => '(max-width: 767px) 90vw, (max-width: 991px) 210px, (max-width: 1280px) 350px, 410px',
                                            'quality' => 80,
                                            'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                                        ]); ?>
                                        
                                        <div class="bm-post-card__date">
                                            <span class="bm-post-card__day"><?= date('d', strtotime($post->created_at)); ?></span>
                                            <span class="bm-post-card__month">Th<?= date('n', strtotime($post->created_at)); ?></span>
                                        </div>
                                    </div>
                                    <div class="bm-post-card__content">
                                        <div class="bm-post-card__title"><?= $post->title; ?></div>
                                        <div class="is-divider"></div>
                                        <div class="bm-post-card__excerpt">
                                            <?= \Illuminate\Support\Str::limit(strip_tags($post->excerpt ?? $post->content), 120, ' [...]'); ?>
                                        </div>
                                    </div>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

    </div>
</section>
<?php endif; ?>