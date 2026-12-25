<?php
    $phones = petstore_phones();
    $email = get_theme_option('email');
    $address = get_theme_option('address');
    $mapUrl = get_theme_option('map_url');
    $form = $data['contact_shortcode_form'] ?? '';
?>
<section class="bm-contact">
    <div class="container">
        <div class="bm-contact__row <?= $form ? '' : 'is-single' ?>">
            <div>
                <h1><?= e(($data['contact_title'] ?? '') ?: $data['title']) ?></h1>
                <div class="bm-prose"><?= bm_the_content($data['content'] ?? '') ?></div>
                <ul class="bm-contact__info">
                    <?php if ($phones): ?>
                    <li><?= petstore_icon('phone') ?><div><b><?= __('theme::contact.phone_label') ?></b>
                        <?php foreach ($phones as $phone): ?>
                        <a href="<?= petstore_tel($phone) ?>"><?= e($phone) ?></a>
                        <?php endforeach; ?>
                    </div></li>
                    <?php endif; ?>
                    <?php if ($email): ?>
                    <li><?= petstore_icon('mail') ?><div><b>Email</b><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></div></li>
                    <?php endif; ?>
                    <?php if ($address): ?>
                    <li><?= petstore_icon('pin') ?><div><b><?= __('theme::contact.address_label') ?></b>
                        <?php if ($mapUrl): ?>
                        <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener"><?= nl2br(e($address)) ?></a>
                        <?php else: ?>
                        <?= nl2br(e($address)) ?>
                        <?php endif; ?>
                    </div></li>
                    <?php endif; ?>
                    <?php if ($hours = get_theme_option('hours')): ?>
                    <li><?= petstore_icon('clock') ?><div><b><?= __('theme::contact.working_time_label') ?></b><?= e($hours) ?></div></li>
                    <?php endif; ?>
                </ul>
            </div>
            <?php if ($form): ?>
            <div class="bm-contact__form"><?= do_shortcode($form) ?></div>
            <?php endif; ?>
        </div>
        <?php if (!empty($data['contact_iframe_map'])): ?>
        <iframe class="bm-contact__map" src="<?= e($data['contact_iframe_map']) ?>" title="<?= __('theme::contact.address_label') ?>" allowfullscreen loading="lazy"></iframe>
        <?php endif; ?>
    </div>
</section>
