<script src="https://accounts.google.com/gsi/client"></script>
<section class="bm-guest-login">
    <div class="container"> 
        <div class="bm-guest-login__title">Đăng nhập</div>
        <?php if (session('error')): ?>
            <div class="bm-admin-notice notice-error">
                <div class="bm-admin-notice__content"><?= session('error') ?></div>
                <button class="notice-dismiss" type="button"></button>
            </div>
        <?php endif ?>
        <div class="bm-guest-login__wrap">
            <div class="bm-guest-login__row"> 
                <div class="bm-guest-login__form"> 
                    <form class="bm-frontend-form" action="<?= current_url() ?>" method="POST">
                        <input type="hidden" name="_token" value="<?= csrf_token(); ?>">
                        <div class="bm-field-container">
                            <div class="bm-field">
                                <label class="bm-field-label" for="username">Tên đăng nhập <span class="bm-required-label">&nbsp;*</span></label>
                                <input class="bm-form-control" type="text" placeholder="Nhập tên đăng nhập" id="username" name="username" autocomplete="off" required>
                            </div>
                            <div class="bm-field">
                                <label class="bm-field-label" for="password">Mật khẩu<span class="bm-required-label">&nbsp;*</span></label>
                                <div class="bm-input-wrapper">
                                    <input class="bm-form-control" type="password" placeholder="Nhập mật khẩu" id="password" name="password" autocomplete="off" required>
                                    <button type="button" class="button-eye" aria-label="Hiển thị mật khẩu">
                                        <svg class="icon-eye" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="bm-field field-layout">
                                <div class="bm-layout-row">
                                    <div class="bm-layout-column">
                                        <div class="bm-field field-checkbox hide-label">
                                            <div class="bm-field-label">Ghi nhớ đăng nhập</div>
                                            <ul>
                                                <li>
                                                    <input class="bm-form-control" type="checkbox" id="remember-me" name="remember-me" value="on">
                                                    <label class="bm-field-label-inline" for="remember-me">Ghi nhớ đăng nhập</label>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="bm-layout-column">
                                        <div class="bm-field forgot-password">
                                            <a href="<?= $data['linkForgotPassword']; ?>">Quên mật khẩu</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="bm-field bm-captcha">
                                <?php if (session('show_recaptcha')): ?>
                                    <?php google_recaptcha_verify_form(); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="bm-submit-container">
                            <button class="bm-submit" type="submit">Đăng nhập</button>
                        </div>
                    </form>
                    <?php if(get_option('google_login_enabled') || get_option('zalo_login_enabled')): ?>
                    <div class="bm-guest-login__text-or"><span></span><span>Hoặc</span><span></span></div>
                    <?php endif; ?>
                    <div class="bm-social-login">
                        <?php if(get_option('google_login_enabled')): ?>
                        <script>
                            <?php
                                $pageID = get_page_id_by_template('page-templates/login');
                                $linkLogin = $pageID ? get_page_link($pageID) : '';
                            ?>
                            window.GOOGLE_CLIENT_ID = "<?= get_option('googleClientId') ?>";
                            window.REDIRECT_URI =  "<?=  $linkLogin.'?provider=google' ?>";
                            window.BM_USE_POPUP = <?= get_option('changePopup') ?>;
                        </script>
                        <button class="bm-btn-social-login bm-btn-google-login" id="bm-ggLogin" data-url="<?= home_url() . 'bm-ajax'; ?>">
                            <img src="<?= get_template_directory_uri().'/html/dist/images/login/icon-login-google.svg'; ?>" alt="icon-login-google">
                            <span>Đăng nhập với Google</span>
                        </button>
                        <?php endif; ?>
                        <?php if(get_option('zalo_login_enabled')): ?>
                        <a class="bm-btn-social-login bm-btn-zalo-login" href="<?=  $linkLogin.'?provider=zalo' ?>"> 
                            <img src="<?= get_template_directory_uri().'/html/dist/images/login/icon-login-zalo.svg'; ?>" alt="icon-login-zalo">
                            <span>Đăng nhập với Zalo</span>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="bm-guest-login__content">
                    <?= $data['content']; ?>
                    <div class="bm-guest-login__cta">
                        <a class="bm-btn bm-btn-primary" href="<?= $data['linkRegister']; ?>">Đăng ký ngay</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>