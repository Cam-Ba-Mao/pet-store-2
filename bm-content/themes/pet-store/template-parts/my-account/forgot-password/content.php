<?php $token = $token ?? ''; ?>
<section class="bm-guest-login">
    <div class="container">
        <div class="bm-guest-login__card is-single">
            <div class="bm-guest-login__main">
                <h1 class="bm-guest-login__title"><?= __('theme::my-account.' . ($token ? 'reset_password' : 'forgot_password')) ?></h1>
                <?php petstore_notices(); ?>
                <form class="bm-frontend-form" action="<?= current_url() . ($token ? '?action=reset&token=' . urlencode($token) : '') ?>" method="POST">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <div class="bm-field-container">
                        <?php if ($token): ?>
                        <?php get_template_part('template-parts/my-account/password-field', ['name' => 'password', 'label' => __('theme::my-account.new_password')]); ?>
                        <?php get_template_part('template-parts/my-account/password-field', ['name' => 'password_confirmation', 'label' => __('theme::my-account.confirm_password')]); ?>
                        <?php else: ?>
                        <div class="bm-field">
                            <label class="bm-field-label" for="email">Email<span class="bm-required-label">&nbsp;*</span></label>
                            <input class="bm-form-control" type="email" id="email" name="email" autocomplete="email" required>
                            <p class="bm-description"><?= __('theme::my-account.forgot_desc') ?></p>
                        </div>
                        <?php if (function_exists('google_recaptcha_verify_form')): ?>
                        <div class="bm-field bm-captcha"><?php google_recaptcha_verify_form(); ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <div class="bm-submit-container">
                        <button class="bm-submit" type="submit"><?= __('theme::my-account.' . ($token ? 'reset_password' : 'send_link')) ?></button>
                    </div>
                </form>
                <p class="bm-guest-login__foot"><a href="<?= petstore_login_url() ?>"><?= __('theme::my-account.back_to_login') ?></a></p>
            </div>
        </div>
    </div>
</section>
