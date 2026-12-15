<header class="bm-header">
    <div class="bm-header__wrap">
        <div class="bm-header__mobile">
            <div class="bm-header-toggler">
                <div class="bm-header-toggler__icon">
                    <span></span>
                </div>
            </div>
            <a class="brand-logo" href="<?= home_url(); ?>" aria-label="logo-header">
                <img src="<?= upload_url(get_option('logo')); ?>" alt="<?= get_option('blogname') ?? ''; ?>" width="155" height="62">
            </a>
            <div class="bm-header__language">
                <?php if (function_exists('pll_the_languages')) pll_the_languages(['dropdown' => 1, 'show_flags' => 1, 'show_names' => 1]); ?>
            </div>
        </div>
        <div class="bm-header__desktop">
            <div class="bm-header__desktop--wrap">
                <a class="brand-logo" href="<?= home_url(); ?>" aria-label="logo-header">
                    <img src="<?= upload_url(get_option('logo')); ?>" alt="<?= get_option('blogname') ?? ''; ?>" width="175" height="70">
                </a>
                <div class="bm-header__desktop--left">
                    <?= bm_nav_menu([
                        'theme_location' => 'header'
                    ]); ?>
                    <div class="bm-header__cta">
                        <div class="bm-header__language">
                            <?php if (function_exists('pll_the_languages')) pll_the_languages(['dropdown' => 1, 'show_flags' => 1, 'show_names' => 1]); ?>
                        </div>
                        <button class="bm-btn-search" aria-label="search">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="11" cy="11" r="6"></circle>
                                <path d="M21 21l-4.35-4.35"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<div class="bm-sidebar-menu">
    <div class="bm-sidebar-menu__outer">
        <div class="bm-sidebar-menu__header">
            <div class="bm-sidebar-menu__close">
                <button class="bm-btn" type="button" id="sidebar-menu-close" aria-label="popup-close">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 384 512">
                        <path fill="#212121" d="M342.6 150.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0L192 210.7 86.6 105.4c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3L146.7 256 41.4 361.4c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0L192 301.3 297.4 406.6c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L237.3 256 342.6 150.6z"/>
                    </svg>
                </button>
            </div>
        </div>
        <div class="bm-sidebar-menu__body">
            <div class="bm-sidebar-menu__inner">
                <div class="bm-sidebar-menu__wrapper">
                    <?= bm_nav_menu([
                        'theme_location' => 'header'
                    ]); ?>
                </div>
            </div>
        </div>
    </div>
</div>