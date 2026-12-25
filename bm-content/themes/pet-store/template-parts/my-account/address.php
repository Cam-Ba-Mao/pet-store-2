<h1 class="bm-account__title"><?= __('theme::my-account.address') ?></h1>
<p class="bm-account__desc"><?= __('theme::my-account.address_desc') ?></p>
<form class="bm-frontend-form bm-account__form" action="<?= e(request()->fullUrl()) ?>" method="POST">
    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
    <div class="bm-field-container">
        <div class="bm-field">
            <label class="bm-field-label" for="shipping-address"><?= __('theme::contact.address_label') ?><span class="bm-required-label">&nbsp;*</span></label>
            <input class="bm-form-control" type="text" placeholder="<?= __('theme::my-account.address_placeholder') ?>" id="shipping-address" name="shipping-address" value="<?= e(get_user_meta($user->id, 'shipping_address', true)) ?>" autocomplete="street-address" required>
        </div>
    </div>
    <div class="bm-submit-container">
        <button class="bm-submit" type="submit"><?= __('theme::my-account.save') ?></button>
    </div>
</form>
