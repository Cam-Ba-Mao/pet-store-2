<section class="bm-default">
    <div class="container"> 
        <div class="bm-default__head">
            <h1 class="bm-title"><?= $data['title']; ?></h1>
        </div>
        <div class="bm-default__content">
            <div class="bm-editor"> 
                <?= bm_the_content($data['content']); ?>
            </div>
        </div>
    </div>
</section>