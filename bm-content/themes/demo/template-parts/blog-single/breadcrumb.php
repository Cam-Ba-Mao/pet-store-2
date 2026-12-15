<?php
    $primaryCat = get_primary_category($post->id);
    $link = '';
    $postSingleBase = get_option('post_slug');
    $postSlug = $post->slug ?? '' ;
    
    if($postSingleBase) {
        $link = url($postSingleBase . '/' . $postSlug);
    } else {
        $link = url($postSlug . '/');
    }

?>
<section class="bm-breadcrumb">
    <div class="container">
        <ul>
            <li>
                <a href="<?= home_url(); ?>"><?= __('theme::global.Trang chủ') ?></a>
            </li>
            <li>
                <a href="<?= $primaryCat->url ?>"><?= $primaryCat->title ?></a>
            </li>
            <li>
                <a class="active" href="<?= $link; ?>"><?= $post->title ?></a>
            </li>
        </ul>
    </div>
</section>