<?php if(!empty($data['about_story_title'])): ?>
<section class="bm-about-story">
    <div class="container">
        <div class="bm-about-story__head"> 
            <h2 class="bm-title"><?= $data['about_story_title']; ?></h2>
            <div class="bm-about-story__head--desc"> 
                <?= $data['about_story_desc'] ?? ''; ?>
            </div>
        </div>
        <div class="bm-about-story__row">
            <div class="bm-about-story__col">
                <div class="bm-editor">
                    <?= $data['about_story_editor'] ?? ''; ?>
                </div>
            </div>
            <div class="bm-about-story__col">
                <div class="bm-about-story__image">
                    <?= responsiveImage(upload_url($data['about_story_image']), [
                        'alt' => 'avatar',
                        'sizes' => [300, 500, 700],
                        'sizes_attr' => '(max-width: 600px) 330px, (max-width: 768px) 161px, (max-width: 991px) 221px, (max-width: 1200px) 301px, 330px',
                        'quality' => 80,
                        'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                        'fetchpriority' => 'high',
                    ]); ?>
                </div>
            </div>
        </div>
        <?php if(!empty($data['about_story_progress_title'])): ?>
        <div class="bm-about-story-progress"> 
            <div class="bm-about-story-progress__head"> 
                <h2 class="bm-title"><?= $data['about_story_progress_title']; ?></h2>
                <div class="bm-about-story-progress__head--desc">
                    <?= $data['about_story_progress_desc'] ?? ''; ?>
                </div>
            </div>
            <?php if(!empty($data['about_story_progress_items']) && is_array($data['about_story_progress_items'])): ?>
            <?php foreach( $data['about_story_progress_items'] as $key => $item ): ?>
                <?php if (!empty($item['image']) && !empty($item['editor'])): ?>
                    <div class="bm-about-story-progress__row"> 
                        <div class="bm-about-story-progress__col">
                            <div class="bm-about-story-progress__image anim-img"> 
                                <?= responsiveImage(upload_url($item['image']), [
                                    'alt' => 'about-story-'.($key + 1),
                                    'sizes' => [300, 500, 700, 1000, 1300],
                                    'sizes_attr' => '(max-width: 600px) 90vw, (max-width: 768px) 242px, (max-width: 991px) 332px, (max-width: 1200px) 452px, (max-width: 1400px) 542px, 632px',
                                    'quality' => 80,
                                    'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                                ]); ?>
                            </div>
                        </div>
                        <div class="bm-about-story-progress__col">
                            <div class="bm-editor"> 
                                <?= $item['editor'] ?? ''; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>