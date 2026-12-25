<?php
    $google = (int) get_option('google_login_enabled') === 1;
    $zalo = (int) get_option('zalo_login_enabled') === 1;
    $loginUrl = $data['linkLogin'];
?>
<?php if ($google): ?>
<script src="https://accounts.google.com/gsi/client"></script>
<script>
    window.GOOGLE_CLIENT_ID = <?= json_encode((string) get_option('googleClientId')) ?>;
    window.REDIRECT_URI = <?= json_encode($loginUrl . '?provider=google', JSON_UNESCAPED_SLASHES) ?>;
    window.BM_USE_POPUP = <?= (int) get_option('changePopup') ?>;
</script>
<?php endif; ?>
<section class="bm-guest-login">
    <div class="container">
        <div class="bm-guest-login__card">
            <div class="bm-guest-login__main">
                <h1 class="bm-guest-login__title"><?= __('theme::my-account.login') ?></h1>
                <?php petstore_notices(); ?>
                <form class="bm-frontend-form" action="<?= current_url() ?>" method="POST">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <div class="bm-field-container">
                        <div class="bm-field">
                            <label class="bm-field-label" for="username"><?= __('theme::my-account.username_or_email') ?><span class="bm-required-label">&nbsp;*</span></label>
                            <input class="bm-form-control" type="text" id="username" name="username" value="<?= e(bm_old('username')) ?>" autocomplete="username" required>
                        </div>
                        <?php get_template_part('template-parts/my-account/password-field', ['name' => 'password', 'label' => __('theme::my-account.password'), 'autocomplete' => 'current-password']); ?>
                        <div class="bm-guest-login__options">
                            <div class="bm-field field-checkbox">
                                <ul>
                                    <li>
                                        <input class="bm-form-control-inline" type="checkbox" id="remember-me" name="remember-me" value="on">
                                        <label class="bm-field-label-inline" for="remember-me"><?= __('theme::my-account.remember') ?></label>
                                    </li>
                                </ul>
                            </div>
                            <?php if ($data['linkForgotPassword']): ?>
                            <a href="<?= $data['linkForgotPassword'] ?>"><?= __('theme::my-account.forgot_password') ?></a>
                            <?php endif; ?>
                        </div>
                        <?php if (session('show_recaptcha') && function_exists('google_recaptcha_verify_form')): ?>
                        <div class="bm-field bm-captcha"><?php google_recaptcha_verify_form(); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="bm-submit-container">
                        <button class="bm-submit" type="submit"><?= __('theme::my-account.login') ?></button>
                    </div>
                </form>
                <?php if ($google || $zalo): ?>
                <div class="bm-guest-login__or"><?= __('theme::my-account.or') ?></div>
                <div class="bm-social-login">
                    <?php if ($google): ?>
                    <button class="bm-btn-social-login" id="bm-ggLogin" type="button" data-url="<?= url('bm-ajax') ?>">
                        <img src="<?= petstore_dist('images/login/icon-login-google.svg') ?>" alt="" width="22" height="22"><?= __('theme::my-account.login_with') ?> Google
                    </button>
                    <?php endif; ?>
                    <?php if ($zalo): ?>
                    <a class="bm-btn-social-login" href="<?= $loginUrl . '?provider=zalo' ?>">
                        <img src="<?= petstore_dist('images/login/icon-login-zalo.svg') ?>" alt="" width="22" height="22"><?= __('theme::my-account.login_with') ?> Zalo
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="bm-guest-login__side">
                <?php if (trim(strip_tags($data['content'] ?? '')) !== ''): ?>
                <div><?= bm_the_content($data['content']) ?></div>
                <?php else: ?>
                <h2><?= __('theme::my-account.no_account') ?></h2>
                <p><?= __('theme::my-account.register_desc') ?></p>
                <?php endif; ?>
                <?php if ($data['linkRegister']): ?>
                <p><a class="bm-btn bm-btn-outline-primary" href="<?= $data['linkRegister'] ?>"><?= __('theme::my-account.register') ?></a></p>
                <?php endif; ?>
                <img src="<?= petstore_dist('images/home/shiba.png') ?>" alt="" width="300" height="300" loading="lazy">
            </div>
        </div>
    </div>
</section>
