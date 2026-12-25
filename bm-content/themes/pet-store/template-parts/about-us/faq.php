<?php if (empty($data['faq_items']) || !is_array($data['faq_items'])) return; ?>
<section class="bm-faq bm-section">
    <div class="container">
        <?php if (!empty($data['faq_title'])): ?>
        <div class="bm-section__head"><h2 class="bm-title"><?= e($data['faq_title']) ?></h2></div>
        <?php endif; ?>
        <div class="bm-faq__row <?= empty($data['faq_image']) ? 'is-single' : '' ?>">
            <div class="bm-accordion style2" data-accordion data-show="true" data-lock="true">
                <?php foreach ($data['faq_items'] as $item): ?>
                <div class="bm-accordion-item">
                    <div class="bm-accordion-header"><span><?= $item['title'] ?? '' ?></span><i class="icon angle-down"></i></div>
                    <div class="bm-accordion-content">
                        <div class="bm-accordion-content__inner"><?= $item['content'] ?? '' ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($data['faq_image'])): ?>
            <img src="<?= upload_url($data['faq_image']) ?>" alt="" loading="lazy">
            <?php endif; ?>
        </div>
    </div>
</section>
