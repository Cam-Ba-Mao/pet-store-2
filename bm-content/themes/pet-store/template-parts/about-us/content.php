<?php if(!empty($data['intro_title'])): ?>
<section class="bm-about-us"> 
    <div class="container"> 
        <div class="bm-about-us__row"> 
            <div class="bm-about-us__content"> 
                <h2 class="bm-title" data-aos="fade-down" data-aos-duration="600" data-aos-delay="100"><?= $data['intro_title']; ?></h2>
                <?php if(!empty($data['intro_editor'])): ?>
                <?= $data['intro_editor']; ?>
                <?php endif; ?>
            </div>
            <?php if(!empty($data['intro_image'])): ?>
            <div class="bm-about-us__image">
                <img src='<?= upload_url($data['intro_image']); ?>' alt="">
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>