<?php if (trim(strip_tags((string) ($data['content'] ?? ''), '<img><iframe><video>')) === '') return; ?>
<section class="bm-product-overview">
    <div class="container">
        <h2 class="bm-title"><?= __('woocommerce::global.Thông tin chi tiết') ?></h2>
        <div class="bm-prose"><?= $data['content'] ?></div>
    </div>
</section>
