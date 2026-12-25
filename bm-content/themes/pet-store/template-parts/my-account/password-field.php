<div class="bm-field">
    <label class="bm-field-label" for="<?= $name ?>"><?= $label ?><span class="bm-required-label">&nbsp;*</span></label>
    <div class="bm-input-wrapper">
        <input class="bm-form-control" type="password" id="<?= $name ?>" name="<?= $name ?>" autocomplete="<?= $autocomplete ?? 'new-password' ?>" required>
        <button type="button" class="button-eye" aria-label="<?= __('theme::my-account.show_password') ?>"><?= petstore_icon('eye') ?></button>
    </div>
</div>
