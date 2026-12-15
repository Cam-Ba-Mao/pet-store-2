<footer class="bm-shop-footer">
    <div class="bm-shop-footer__info">
        <div class="container">
            <div class="bm-shop-footer__inner">
                <div class="bm-shop-footer__border">
                    <div class="row bm-shop-footer__rowtop">
                        <div class="col-md-6 col-xl-5">
                            <div class="bm-shop-footer__logo-bm-shop">
                                <a href="<?= home_url() ?>" aria-label="logo-footer"> 
                                    <?= responsiveImage(get_template_directory_uri().'/html/dist/images/logo-white.png', [
                                        'alt' => 'logo-footer',
                                        'sizes' => [238, 480],
                                        'sizes_attr' => '(max-width: 480px) 50vw, 238px',
                                        'quality' => 75,
                                        'webp' => true,
                                        'loading' => 'lazy',
                                        'fetchpriority' => 'auto',
                                        'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                                    ]) ?>
                                </a>
                            </div>
                        </div>
                        <div class="col-md-6 col-xl-4"></div>
                        <div class="col-md-6 col-xl-3">
                            <div class="bm-shop-footer__social">
                                <a href="<?= home_url() ?>" aria-label="social-facebook"> 
                                    <img src="<?= get_template_directory_uri().'/html/dist/images/social/logo-facebook.svg' ?>" alt="social-facebook" width="24" height="24" loading="lazy">
                                </a>
                                <a href="<?= home_url() ?>" aria-label="social-instagram"> 
                                    <img src="<?= get_template_directory_uri().'/html/dist/images/social/logo-instagram.svg' ?>" alt="social-instagram" width="24" height="24" loading="lazy">
                                </a>
                                <a href="<?= home_url() ?>" aria-label="social-youtube"> 
                                    <img src="<?= get_template_directory_uri().'/html/dist/images/social/logo-youtube.svg' ?>" alt="social-youtube" width="24" height="24" loading="lazy">
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row bm-shop-footer__row">
                    <div class="col-lg-6 col-xl-5 bm-shop-footer__item">
                        <div class="bm-shop-footer__title">Pet Store</div>
                        <ul>
                            <li class="bm-shop-footer__contact--phone"> 
                                <span>Hotline: </span><a href="tel:0773 525 232">0773 525 232</a><a href="tel:0333 14 1992">0333 14 1992</a>
                            </li>
                            <li><span><?= __('theme::footer.address' ); ?> </span><?= __('theme::footer.address_value' ); ?></li>
                            <li> <span>Email: </span><a href="mailto:petstore@gmail.com">petstore@gmail.com</a></li>
                        </ul>
                    </div>
                    <div class="col-lg-6 col-xl-4 bm-shop-footer__item">
                        <div class="bm-shop-footer__desc">
                            <?= bm_nav_menu([
                                'theme_location' => 'menu-footer-1'
                            ]); ?>
                        </div>
                    </div>
                    <div class="col-lg-6 col-xl-3 bm-shop-footer__item">
                        <div class="bm-shop-footer__follow">
                            <?= bm_nav_menu([
                                'theme_location' => 'menu-footer-2'
                            ]); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="bm-shop-footer__bottom">
            <div class="container">
                <div class="bm-shop-footer__bottom--copyright"><?php printf('Copyright © %s Pet Store', date('Y')); ?></div>
            </div>
        </div>
    </div>
</footer>