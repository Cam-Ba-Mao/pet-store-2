<section class="bm-general">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="bm-general__head"> 
                    <h1><?= $page->title; ?></h1>
                </div>
                <div class="bm-general__content">
                    <?= bm_the_content($page->content); ?>
                </div>
            </div>
        </div>
    </div>
</section>