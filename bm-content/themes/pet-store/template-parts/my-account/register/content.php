<?php
    $loginUrl = petstore_login_url();
    $required = '<span class="bm-required-label">&nbsp;*</span>';
    $gender = bm_old('gender');
?>
<section class="bm-guest-login">
    <div class="container">
        <div class="bm-guest-login__card is-single">
            <div class="bm-guest-login__main">
                <h1 class="bm-guest-login__title"><?= __('theme::my-account.register') ?></h1>
                <?php petstore_notices(); ?>
                <form class="bm-frontend-form" action="<?= current_url() ?>" method="POST">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <div class="bm-field-container is-grid">
                        <div class="bm-field">
                            <label class="bm-field-label" for="username"><?= __('theme::my-account.username') . $required ?></label>
                            <input class="bm-form-control" type="text" id="username" name="username" value="<?= e(bm_old('username')) ?>" autocomplete="username" required>
                        </div>
                        <div class="bm-field">
                            <label class="bm-field-label" for="fullname"><?= __('theme::my-account.fullname') . $required ?></label>
                            <input class="bm-form-control" type="text" id="fullname" name="fullname" value="<?= e(bm_old('fullname')) ?>" autocomplete="name" required>
                        </div>
                        <div class="bm-field is-wide">
                            <label class="bm-field-label" for="email"><?= 'Email' . $required ?></label>
                            <input class="bm-form-control" type="email" id="email" name="email" value="<?= e(bm_old('email')) ?>" autocomplete="email" required>
                            <p class="bm-description"><?= __('theme::my-account.password_by_email') ?></p>
                        </div>
                        <div class="bm-field">
                            <label class="bm-field-label" for="phonenumber"><?= __('theme::my-account.phone_number') ?></label>
                            <input class="bm-form-control" type="tel" id="phonenumber" name="phonenumber" value="<?= e(bm_old('phonenumber')) ?>" autocomplete="tel">
                        </div>
                        <div class="bm-field field-birthday">
                            <label class="bm-field-label" for="birthday"><?= __('theme::my-account.birth') ?></label>
                            <input class="bm-form-control hasDatepicker" type="text" id="birthday" name="birthday" value="<?= e(bm_old('birthday')) ?>" autocomplete="off">
                        </div>
                        <div class="bm-field field-radio style-inline is-wide">
                            <div class="bm-field-label"><?= __('theme::my-account.gender') ?></div>
                            <ul>
                                <?php foreach (['Male' => 'male', 'Female' => 'female'] as $value => $key): ?>
                                <li>
                                    <input class="bm-form-control-inline" type="radio" id="<?= $key ?>" name="gender" value="<?= $value ?>" <?= $gender === $value ? 'checked' : '' ?>>
                                    <label class="bm-field-label-inline" for="<?= $key ?>"><?= __('theme::my-account.' . $key) ?></label>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php if (function_exists('google_recaptcha_verify_form')): ?>
                        <div class="bm-field bm-captcha is-wide"><?php google_recaptcha_verify_form(); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="bm-submit-container">
                        <button class="bm-submit" type="submit"><?= __('theme::my-account.register') ?></button>
                    </div>
                </form>
                <p class="bm-guest-login__foot"><?= __('theme::my-account.have_account') ?> <a href="<?= $loginUrl ?>"><?= __('theme::my-account.login') ?></a></p>
            </div>
        </div>
    </div>
</section>
