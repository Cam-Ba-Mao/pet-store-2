<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
bm_enqueue_style('font-awesome-main', bm_admin_directory_uri('html/dist/font-awesome/css/fontawesome.min.css'), true);
bm_enqueue_style('font-awesome-solid', bm_admin_directory_uri('html/dist/font-awesome/css/solid.min.css'), true);
bm_enqueue_style('font-awesome-brands', bm_admin_directory_uri('html/dist/font-awesome/css/brands.min.css'), true);
bm_enqueue_style('admin-bar', bm_admin_directory_uri('html/dist/css/admin-bar.min.css'), true);
// Chạy ở footer, sau khi CSS trong <head> đã in xong, nên phải in tại đây
bm_print_styles();
?>
<?php
$user = \BmAdmin\Core\Services\BmAuth::user();
$user_name = $user ? $user->display_name : (session('user_name') ?? 'Khách');
$avatar_url = $user && $user->avatar ? upload_url($user->avatar) : bm_admin_directory_uri('html/dist/images/default-avatar.png');
?>
<div class="bm-adminbar" data-theme="<?= e(admin_color_scheme()) ?>">
    <div class="bm-adminbar__left">
        <ul dropdown>
            <li>
                <a href="<?= url('/bm-admin'); ?>" class="site-name">
                    <?php if (!empty(get_option('favicon'))): ?>
                        <img src="<?= upload_url(get_option('favicon')) ?>" alt="">
                    <?php else: ?>
                        <i class="fa-solid fa-home"></i>
                    <?php endif; ?>
                    <span class="title"><?= get_option('blogname'); ?></span>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="<?= url('/bm-admin'); ?>"><?= __('admin::global.Bảng tin'); ?></a>
                    </li>
                    <li>
                        <a href="<?= admin_url('themes'); ?>"><?= __('admin::global.Giao diện') ?></a>
                    </li>
                    <li>
                        <a href="<?= admin_url('menus'); ?>">Menus</a>
                    </li>
                </ul>
            </li>
            <li>
                <a href="javascript:void(0);">
                    <i class="fa-solid fa-plus"></i>
                    <span class="title"><?= __('admin::global.Tạo Mới'); ?></span>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="<?= admin_url('page', 'create'); ?>"><?= __('admin::global.Trang'); ?></a>
                    </li>
                    <li>
                        <a href="<?= admin_url('post', 'create'); ?>"><?= __('admin::global.Bài viết'); ?></a>
                    </li>
                </ul>
            </li>
            <?php if ($user) : ?>
                <?php do_action('bm_admin_bar'); ?>

            <?php endif; ?>
        </ul>
    </div>
    <div class="bm-adminbar__right">
        <ul dropdown>
            <li>
                <a href="<?= admin_url('profile') ?>">
                    <?= __('admin::global.Chào'); ?>, <?= $user_name; ?>
                    <img width="25" src="<?= $avatar_url; ?>" alt="<?= $user_name; ?>">
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="<?= admin_url('profile') ?>">
                            <i class="fa fa-user"></i><?= __('admin::global.Sửa hồ sơ'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?= url('bm-logout') ?>">
                            <i class="fa fa-sign-out"></i><?= __('admin::global.Đăng xuất'); ?>
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</div>
<script>
    // Lấy tất cả các phần tử li bên trong các phần tử có thuộc tính "dropdown"
    document.querySelectorAll('[dropdown] > li').forEach(function(item) {
        item.addEventListener('mouseenter', function() {
            // Hiển thị ul bên trong phần tử hiện tại khi hover
            const dropdownMenu = item.querySelector('ul');
            if (dropdownMenu) dropdownMenu.style.display = 'block';
            item.classList.add('active');
        });

        item.addEventListener('mouseleave', function() {
            // Ẩn ul khi chuột rời khỏi phần tử
            const dropdownMenu = item.querySelector('ul');
            if (dropdownMenu) dropdownMenu.style.display = 'none';
            item.classList.remove('active');
        });
    });
</script>