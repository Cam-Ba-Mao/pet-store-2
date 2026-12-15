<?php 
    $currentLang = frontend_locale();
    $option = get_fields('option', 'general-settings');
?>
<?php if (!empty($option['subscribe_title_'. $currentLang])): ?>
<section class="bm-subscribe-section">
    <div class="container">
        <h2 class="bm-title"><?= $option['subscribe_title_'. $currentLang] ?? '' ?></h2>
        
        <?php if (!empty($option['subscribe_link_'. $currentLang])): ?>
            <a class="bm-btn bm-btn-primary" 
               href="<?= $option['subscribe_link_'. $currentLang]['url'] ?? '#' ?>" 
               target="<?= $option['subscribe_link_'. $currentLang]['target'] ?? '_self' ?>">
               <?= $option['subscribe_link_'. $currentLang]['title'] ?? 'Đăng ký nhận tin' ?>
            </a>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>