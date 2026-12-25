<h1 class="bm-account__title"><?= __('theme::my-account.change_password') ?></h1>
<form class="bm-frontend-form bm-account__form is-narrow" action="<?= e(request()->fullUrl()) ?>" method="POST">
    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
    <div class="bm-field-container">
        <?php get_template_part('template-parts/my-account/password-field', ['name' => 'old-password', 'label' => __('theme::my-account.old_password'), 'autocomplete' => 'current-password']); ?>
        <?php get_template_part('template-parts/my-account/password-field', ['name' => 'new-password', 'label' => __('theme::my-account.new_password')]); ?>
        <?php get_template_part('template-parts/my-account/password-field', ['name' => 're-enter-new-password', 'label' => __('theme::my-account.confirm_password')]); ?>
    </div>
    <div class="bm-submit-container">
        <button class="bm-submit" type="submit"><?= __('theme::my-account.change_password') ?></button>
    </div>
</form>
