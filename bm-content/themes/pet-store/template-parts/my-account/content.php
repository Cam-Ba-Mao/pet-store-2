<?php
    $current = petstore_account_current();
    $tabs = petstore_account_tabs();
?>
<section class="bm-account">
    <div class="container bm-account__row">
        <aside class="bm-account__side">
            <div class="bm-account__user">
                <label class="bm-account__avatar" for="avatar_logo" title="<?= __('theme::my-account.change_avatar') ?>">
                    <img class="avatar-preview" src="<?= petstore_avatar_url($user->avatar) ?>" alt="" width="64" height="64">
                    <span><?= petstore_icon('camera') ?></span>
                </label>
                <input class="visually-hidden" type="file" id="avatar_logo" accept="image/*" aria-label="<?= __('theme::my-account.change_avatar') ?>">
                <div>
                    <div class="bm-account__name"><?= e($user->display_name) ?></div>
                    <div class="bm-account__login"><?= e($user->user_login) ?></div>
                </div>
            </div>
            <nav class="bm-account__nav">
                <?php foreach ($tabs as $key => [$url, $label, $icon]): ?>
                <a class="<?= $current === $key ? 'active' : '' ?>" href="<?= $url ?>"><?= petstore_icon($icon) ?><span><?= $label ?></span></a>
                <?php endforeach; ?>
                <a href="<?= $tabs['profile'][0] . '?action=logout' ?>"><?= petstore_icon('logout') ?><span><?= __('theme::my-account.logout') ?></span></a>
            </nav>
        </aside>
        <div class="bm-account__main">
            <?php petstore_notices(); ?>
            <?php get_template_part('template-parts/my-account/' . $view, ['user' => $user] + $view_data); ?>
        </div>
    </div>
</section>
