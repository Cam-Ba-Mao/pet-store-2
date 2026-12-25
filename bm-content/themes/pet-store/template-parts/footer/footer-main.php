<?php
    $logo = get_theme_option('logo_white') ? upload_url(get_theme_option('logo_white')) : petstore_dist('images/logo-white.png');
    $siteName = e(get_option('blogname'));
    $about = get_theme_option('footer_about');
    $phones = petstore_phones();
    $email = get_theme_option('email');
    $address = get_theme_option('address');
    $mapUrl = get_theme_option('map_url');
    $hours = get_theme_option('hours');
    $menus = array_filter([
        [__('theme::footer.shop'), bm_nav_menu(['theme_location' => 'menu-footer-1'])],
        [__('theme::footer.support'), bm_nav_menu(['theme_location' => 'menu-footer-2'])],
    ], fn ($menu) => str_contains((string) $menu[1], '<li'));
?>
<footer class="bm-footer">
    <div class="container bm-footer__grid">
        <div>
            <a class="bm-footer__logo" href="<?= home_url() ?>">
                <img src="<?= $logo ?>" alt="<?= $siteName ?>" width="215" height="56" loading="lazy">
            </a>
            <?php if ($about): ?>
            <p class="bm-footer__about"><?= nl2br(e($about)) ?></p>
            <?php endif; ?>
            <?php if ($socials = petstore_socials()): ?>
            <div class="bm-footer__social">
                <?php foreach ($socials as $social): ?>
                <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener" aria-label="<?= $social['label'] ?>"><?= petstore_icon($social['icon']) ?></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <div>
            <h2 class="bm-footer__title"><?= __('theme::footer.contact') ?></h2>
            <ul class="bm-footer__contact">
                <?php if ($phones): ?>
                <li><?= petstore_icon('phone') ?><div>
                    <?php foreach ($phones as $phone): ?>
                    <a href="<?= petstore_tel($phone) ?>"><?= e($phone) ?></a>
                    <?php endforeach; ?>
                </div></li>
                <?php endif; ?>
                <?php if ($email): ?>
                <li><?= petstore_icon('mail') ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
                <?php endif; ?>
                <?php if ($address): ?>
                <li><?= petstore_icon('pin') ?>
                    <?php if ($mapUrl): ?>
                    <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener"><?= nl2br(e($address)) ?></a>
                    <?php else: ?>
                    <span><?= nl2br(e($address)) ?></span>
                    <?php endif; ?>
                </li>
                <?php endif; ?>
                <?php if ($hours): ?>
                <li><?= petstore_icon('clock') ?><span><?= e($hours) ?></span></li>
                <?php endif; ?>
            </ul>
        </div>
        <?php foreach ($menus as [$title, $menu]): ?>
        <div>
            <h2 class="bm-footer__title"><?= $title ?></h2>
            <?= $menu ?>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="bm-footer__bottom">
        <div class="container">© <?= date('Y') ?> <?= $siteName ?></div>
    </div>
</footer>

<div class="bm-quick">
    <button class="bm-scroll-to-top" type="button" aria-label="<?= __('theme::footer.to_top') ?>"><?= petstore_icon('up') ?></button>
    <?php foreach (['messenger' => 'Messenger', 'zalo' => 'Zalo'] as $key => $label): ?>
    <?php if ($url = get_theme_option($key)): ?>
    <a href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= $label ?>"><img src="<?= petstore_dist("images/icon-$key.svg") ?>" alt="" width="24" height="24" loading="lazy"></a>
    <?php endif; ?>
    <?php endforeach; ?>
</div>
