<?php
    $gender = get_user_meta($user->id, 'gender', true);
    $birthday = get_user_meta($user->id, 'birthday', true);
    $pendingEmail = get_user_meta($user->id, 'pending_email', true);
    $required = '<span class="bm-required-label">&nbsp;*</span>';
?>
<h1 class="bm-account__title"><?= __('theme::my-account.personal_profile') ?></h1>
<?php if ($pendingEmail && $pendingEmail !== $user->user_email): ?>
<div class="bm-admin-notice notice-info">
    <?= __('theme::my-account.email_pending', ['email' => e($pendingEmail)]) ?>
    <a href="<?= current_url() . '?action=cancel-email' ?>"><?= __('theme::my-account.cancel') ?></a>
</div>
<?php endif; ?>
<form class="bm-frontend-form bm-account__form" action="<?= current_url() ?>" method="POST">
    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
    <div class="bm-field-container is-grid">
        <div class="bm-field">
            <label class="bm-field-label" for="full-name"><?= __('theme::my-account.fullname') . $required ?></label>
            <input class="bm-form-control" type="text" id="full-name" name="full-name" autocomplete="name" required value="<?= e($user->display_name) ?>">
        </div>
        <div class="bm-field">
            <label class="bm-field-label" for="phone-number"><?= __('theme::my-account.phone_number') ?></label>
            <input class="bm-form-control" type="tel" id="phone-number" name="phone-number" autocomplete="tel" value="<?= e($user->phone) ?>">
        </div>
        <div class="bm-field is-wide">
            <label class="bm-field-label" for="email"><?= 'Email' . $required ?></label>
            <input class="bm-form-control" type="email" id="email" name="email" autocomplete="email" required value="<?= e($user->user_email) ?>">
            <p class="bm-description"><?= __('theme::my-account.change_email') ?></p>
        </div>
        <div class="bm-field field-birthday">
            <label class="bm-field-label" for="birthday"><?= __('theme::my-account.birth') ?></label>
            <input class="bm-form-control hasDatepicker" type="text" id="birthday" name="birthday" autocomplete="off" value="<?= e($birthday) ?>">
        </div>
        <div class="bm-field field-radio style-inline">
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
        <?php if ((int) get_option('zalo_login_enabled') === 1): ?>
        <div class="bm-field is-wide">
            <div class="bm-field-label">Zalo</div>
            <?php if ($user->zalo_id): ?>
            <p class="bm-description"><?= __('theme::my-account.zalo_linked') ?></p>
            <?php else: ?>
            <a class="bm-btn bm-btn-outline-primary" href="<?= url('zalo-connect') ?>"><?= __('theme::my-account.zalo_link') ?></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    <div class="bm-submit-container">
        <button class="bm-submit" type="submit"><?= __('theme::my-account.save') ?></button>
    </div>
</form>
