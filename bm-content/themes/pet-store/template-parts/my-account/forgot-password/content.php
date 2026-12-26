<section class="bm-guest-login">
    <div class="container"> 
        <div class="bm-guest-login__title">Quên mật khẩu</div>
        <?php if (session('error')): ?>
            <div class="bm-admin-notice notice-error">
                <div class="bm-admin-notice__content"><?= session('error') ?></div>
                <button class="notice-dismiss" type="button"></button>
            </div>
        <?php endif ?>
        <?php if (session('success')): ?>
            <div class="bm-admin-notice notice-success">
                <div class="bm-admin-notice__content"><?= session('success') ?></div>
                <button class="notice-dismiss" type="button"></button>
            </div>
        <?php endif ?>

        <div class="bm-guest-login__wrap">
            <form class="bm-frontend-form" action="<?= current_url() ?>" method="POST">
                <input type="hidden" name="_token" value="<?= csrf_token(); ?>">
                <div class="bm-guest-login__form"> 
                    <div class="bm-field-container">
                        <div class="bm-field">
                            <label class="bm-field-label" for="email">Email<span class="bm-required-label">&nbsp;*</span></label>
                            <input class="bm-form-control" type="email" placeholder="Nhập email của bạn" id="email" name="email" required>
                        </div>
                        <div class="bm-field bm-captcha">
                            <?php google_recaptcha_verify_form(); ?>
                        </div>
                    </div>
                    <div class="bm-submit-container">
                        <button class="bm-submit" type="submit">Gửi liên kết đặt lại mật khẩu</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>