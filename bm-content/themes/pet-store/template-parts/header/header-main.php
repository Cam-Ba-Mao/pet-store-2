<?php
    $topbar = trim((string) get_theme_option('topbar_text'));
    $logo = get_theme_option('logo') ? upload_url(get_theme_option('logo')) : petstore_dist('images/logo-color.png');
    $siteName = e(get_option('blogname'));

    $user = \BmAdmin\Core\Services\BmAuth::user();
    $accountTabs = petstore_account_tabs();
    $accountUrl = $user && $accountTabs ? $accountTabs['profile'][0] : petstore_login_url();
    $registerUrl = petstore_page_url('register');

    $hasShop = petstore_has_shop();
    $cartCount = $hasShop ? bm_cart()->getCartSummary()['total_quantity'] : 0;
    $cartUrl = $hasShop ? woocommerce_page_url('cart') : '';
    $shopUrl = $hasShop ? woocommerce_page_url('shop') : '';
    $blogUrl = petstore_page_url('blog');

    // Các ngôn ngữ khác của trang đang xem
    $lang = frontend_locale();
    $languages = [];
    if (function_exists('get_translated_url') && function_exists('pll_get_languages_data')) {
        foreach (pll_get_languages_data()['collection'] as $language) {
            $url = $language->code !== $lang ? get_translated_url($language->code) : null;
            if ($url) {
                $languages[$language->code] = $url;
            }
        }
    }
    $flag = fn ($code) => sprintf('<img src="%s" alt="%s" width="26" height="19">', petstore_dist("images/language-$code.png"), strtoupper($code));
?>
<?php if ($topbar !== ''): ?>
<div class="bm-topbar"><?= e($topbar) ?></div>
<?php endif; ?>
<header class="bm-header">
    <div class="container bm-header__inner">
        <button class="bm-icon-btn bm-header-toggler" type="button" aria-label="Menu" aria-expanded="false" aria-controls="bm-nav"><?= petstore_icon('menu') ?></button>

        <a class="bm-header__logo" href="<?= home_url() ?>">
            <img src="<?= $logo ?>" alt="<?= $siteName ?>" width="192" height="50">
        </a>

        <nav class="bm-nav" id="bm-nav">
            <div class="bm-nav__head">
                <img src="<?= $logo ?>" alt="" width="131" height="34">
                <button class="bm-icon-btn bm-nav__close" type="button" aria-label="<?= __('theme::header.close') ?>"><?= petstore_icon('close') ?></button>
            </div>
            <?= bm_nav_menu(['theme_location' => 'header']) ?>
        </nav>

        <div class="bm-header__cta">
            <button class="bm-icon-btn bm-btn-search" type="button" aria-label="<?= __('theme::header.search') ?>">
                <?= petstore_icon('search') ?><span><?= __('theme::header.search_placeholder') ?></span>
            </button>

            <div class="bm-account-dropdown bm-dropdown">
                <button class="bm-dropdown-toggle bm-icon-btn" type="button" aria-label="<?= __('theme::header.account') ?>"><?= petstore_icon('user') ?></button>
                <div class="bm-dropdown-menu">
                    <?php if ($user): ?>
                    <div class="bm-account-menu__name">
                        <img src="<?= petstore_avatar_url($user->avatar) ?>" alt="" width="40" height="40">
                        <span><?= e($user->display_name) ?></span>
                    </div>
                    <div class="bm-account-menu__links">
                        <?php foreach ($accountTabs as $key => [$url, $label, $icon]): ?>
                        <a class="<?= petstore_account_current() === $key ? 'active' : '' ?>" href="<?= $url ?>"><?= petstore_icon($icon) ?><?= $label ?></a>
                        <?php endforeach; ?>
                        <?php if ($accountTabs): ?>
                        <a href="<?= $accountUrl . '?action=logout' ?>"><?= petstore_icon('logout') ?><?= __('theme::my-account.logout') ?></a>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="bm-account-menu__guest">
                        <a class="bm-btn bm-btn-primary" href="<?= petstore_login_url() ?>"><?= __('theme::my-account.login') ?></a>
                        <?php if ($registerUrl): ?>
                        <a class="bm-btn bm-btn-outline-primary" href="<?= $registerUrl ?>"><?= __('theme::my-account.register') ?></a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($hasShop && (is_page_template('page-templates/cart') || is_page_template('page-templates/checkout'))): ?>
            <a class="bm-icon-btn bm-btn-cart bm-badge" href="<?= $cartUrl ?>" data-count="<?= $cartCount ?>" aria-label="<?= __('theme::header.cart') ?>"><?= petstore_icon('bag') ?></a>
            <?php elseif ($hasShop): ?>
            <button class="bm-icon-btn bm-btn-cart bm-badge" id="bm-btn-cart" type="button" data-count="<?= $cartCount ?>" aria-label="<?= __('theme::header.cart') ?>"><?= petstore_icon('bag') ?></button>
            <?php endif; ?>

            <?php if ($languages): ?>
            <div class="bm-header__language">
                <div class="bm-dropdown">
                    <button class="bm-dropdown-toggle bm-icon-btn" type="button" aria-label="<?= __('theme::header.language') ?>"><?= $flag($lang) ?></button>
                    <ul class="bm-dropdown-menu">
                        <?php foreach ($languages as $code => $url): ?>
                        <li class="bm-dropdown-item"><a href="<?= $url ?>"><?= $flag($code) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="bm-header-search" id="search-popup">
    <div class="bm-header-search__wrap">
        <?php get_search_form(); ?>
        <button class="bm-icon-btn" id="search-popup-close" type="button" aria-label="<?= __('theme::header.close') ?>"><?= petstore_icon('close') ?></button>
    </div>
</div>
<div class="recording-popup" id="recordingPopup">
    <div class="recording-popup__content--head">
        <span><?= __('theme::header.recording') ?></span>
        <button class="bm-icon-btn" id="closePopupBtn" type="button" aria-label="<?= __('theme::header.close') ?>"><?= petstore_icon('close') ?></button>
    </div>
    <img src="<?= petstore_dist('images/icon-speech.gif') ?>" alt="" loading="lazy">
</div>

<?php
    $links = array_filter([
        [home_url(), __('theme::header.home'), 'home', is_front_page()],
        $shopUrl ? [$shopUrl, __('theme::header.shop'), 'shop', is_page_template('page-templates/shop') || is_product_category() || is_singular('product')] : null,
        $cartUrl ? [$cartUrl, __('theme::header.cart'), 'bag', is_page_template('page-templates/cart')] : null,
        $blogUrl ? [$blogUrl, __('theme::header.blog'), 'news', is_page_template('page-templates/blog') || is_category()] : null,
        [$accountUrl, __('theme::header.account'), 'user', is_page_template('page-templates/my-account')],
    ]);
?>
<nav class="bm-bottom-navigation">
    <ul>
        <?php foreach ($links as [$url, $label, $icon, $active]): ?>
        <li class="<?= $active ? 'active' : '' ?>">
            <a class="<?= $icon === 'bag' ? 'bm-btn-cart bm-badge' : '' ?>" href="<?= $url ?>"<?= $icon === 'bag' ? ' data-count="' . $cartCount . '"' : '' ?>>
                <?= petstore_icon($icon) ?><span><?= $label ?></span>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
</nav>
