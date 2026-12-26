<?php
$dogs = [
    [
        'img'  => '/html/dist/images/footer/dog1.png',
        'title'=> 'Jack Russel',
        'desc' => '',
    ],
    [
        'img'  => '/html/dist/images/footer/dog2.png',
        'title'=> 'Parson Russel',
        'desc' => 'Jack Russel',
    ],
    [
        'img'  => '/html/dist/images/footer/dog3.png',
        'title'=> 'Golden Retriever',
        'desc' => 'Gâu Đần',
    ],
    [
        'img'  => '/html/dist/images/footer/dog4.png',
        'title'=> 'Yorkie',
        'desc' => '',
    ],
    [
        'img'  => '/html/dist/images/footer/dog5.png',
        'title'=> 'Bull Pháp',
        'desc' => '',
    ],
    [
        'img'  => '/html/dist/images/footer/dog6.png',
        'title'=> 'Bull Pháp',
        'desc' => '',
    ],
    [
        'img'  => '/html/dist/images/footer/dog7.png',
        'title'=> 'Beagle',
        'desc' => 'Chó săn thỏ',
    ],
    [
        'img'  => '/html/dist/images/footer/dog8.png',
        'title'=> 'PUG',
        'desc' => 'Móm mũm mĩm',
    ],
];
?>

<section class="bm-slider-dog">
    <div class="container">
        <div class="bm-slider-dog__list">
            <?php foreach($dogs as $dog): ?>
                <div class="bm-slider-dog__item">
                    <div class="wobble-horizontal">
                        <!-- <img width="150" height="185" src="<?= resizeImage(get_template_directory_uri() . $dog['img']) ?>" alt="<?= $dog['title'] ?>"> -->
                        <?= responsiveImage(get_template_directory_uri() . $dog['img'], [
                            'alt' => $dog['title'],
                            'sizes' => [120, 150],
                            'sizes_attr' => '(max-width: 480px) 50vw, 150px',
                            'quality' => 80,
                            'webp' => true,
                            'fetchpriority' => 'auto',
                            'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                        ]) ?>
                    </div>
                    <div class="bm-slider-dog__item--footer">
                        <div class="bm-slider-dog__item--title"><?= $dog['title'] ?></div>
                        <?php if(!empty($dog['desc'])): ?>
                            <div class="bm-slider-dog__item--desc"><?= $dog['desc'] ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
