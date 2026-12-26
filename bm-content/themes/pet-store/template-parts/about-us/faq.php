<?php if(!empty($data['faq_title'])): ?>
<section class="bm-faq">
    <div class="container"> 
        <h2 class="bm-title" data-aos="fade-down" data-aos-duration="600" data-aos-delay="100"><?= $data['faq_title']; ?></h2>
        <?php if(!empty($data['faq_items']) && is_array($data['faq_items'])): ?>
        <div class="bm-faq__row"> 
            <div class="bm-accordion style2" data-accordion data-show="true" data-lock="true">
                <?php foreach( $data['faq_items'] as $item ): ?>
                <div class="bm-accordion-item" data-aos="fade-up" data-aos-duration="800" data-aos-easing="ease-in-ease" data-aos-offset="-100" data-aos-delay="0">
                    <div class="bm-accordion-header"><span><?= $item['title']; ?></span><i class="icon angle-down"></i></div>
                    <div class="bm-accordion-content">
                        <div class="bm-accordion-content__inner">
                            <?= $item['content']; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if(!empty($data['faq_image'])): ?>
            <div class="bm-faq__image">
                <img src='<?= upload_url($data['faq_image']); ?>' alt="">
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>