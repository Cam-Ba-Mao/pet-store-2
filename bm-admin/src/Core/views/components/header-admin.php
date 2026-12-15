<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
bm_enqueue_style('font-awesome-main', bm_admin_directory_uri('html/dist/font-awesome/css/fontawesome.min.css'), true);
bm_enqueue_style('font-awesome-solid', bm_admin_directory_uri('html/dist/font-awesome/css/solid.min.css'), true);
bm_enqueue_style('font-awesome-brands', bm_admin_directory_uri('html/dist/font-awesome/css/brands.min.css'), true);
?>
<style>
    body.bm-admin-bar {
        padding-top: 40px !important;
    }

    ul {
        padding: 0;
        margin: 0;
        list-style: none;
    }

    .bm-adminbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: fixed;
        top: 0;
        left: 0;
        z-index: 9999;
        width: 100%;
        height: 40px;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
        font-weight: 400;
        font-size: 14px;
        background: var(--bm-admin-sidebar-bg);
    }

    .bm-adminbar .fa-solid, .bm-adminbar .fa-brands {
        font-size: 18px;
    }

    @media screen and (max-width: 767px) {
        .bm-adminbar .title {
            display: none;
        }
    }

    .bm-adminbar .site-name img {
        width: 20px;
        height: 20px;
        background: #f0f0f1;
        border-radius: 2px;
        -o-object-fit: contain;
        object-fit: contain;
    }

    .bm-adminbar__left,
    .bm-adminbar__right {
        display: flex;
        align-items: center;
        height: 100%;
    }

    .bm-adminbar__left>ul>li,
    .bm-adminbar__right>ul>li {
        float: left;
        position: relative;
    }

    .bm-adminbar__left>ul>li:hover,
    .bm-adminbar__right>ul>li:hover {
        background: var(--bm-admin-submenu-bg);
    }

    .bm-adminbar__left>ul>li>a,
    .bm-adminbar__right>ul>li>a {
        color: var(--bm-admin-text);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        gap: 10px;
        padding: 0 10px;
        min-height: 40px;
    }

    .bm-adminbar__left>ul>li>a:hover,
    .bm-adminbar__right>ul>li>a:hover {
        color: var(--bm-admin-text-hover);
        background: var(--bm-admin-submenu-bg);
    }

    .bm-adminbar__left>ul>li .dropdown-menu,
    .bm-adminbar__right>ul>li .dropdown-menu {
        margin: 0;
        padding: 6px 0;
        background: var(--bm-admin-submenu-bg);
        position: absolute;
        top: 100%;
        left: 0;
        z-index: 1000;
        display: none;
        min-width: 180px;        /* Tăng nhẹ độ rộng tối thiểu cho đẹp */
        width: max-content;      /* Dùng max-content thay cho 100% để menu ôm vừa nội dung chữ */
        max-width: 280px;        /* Giới hạn độ rộng tối đa tránh quá dài */
        list-style: none;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3); /* Thêm bóng nhẹ giúp phân tách với trang */
    }

    .bm-adminbar .dropdown-menu .dropdown-header {
        padding: 6px 12px 4px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: #888888;
        letter-spacing: 0.5px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 4px;
    }

    .bm-adminbar__left>ul>li .dropdown-menu a,
    .bm-adminbar__right>ul>li .dropdown-menu a {
        padding: 5px 10px;
        font-weight: 400;
        font-size: 14px;
        line-height: 1.42857143;
        color: var(--bm-admin-submenu-text);
        white-space: nowrap;
        gap: 8px;
        display: flex;
        align-items: center;
    }

    .bm-adminbar__left>ul>li .dropdown-menu a i,
    .bm-adminbar__right>ul>li .dropdown-menu a i {
        flex-shrink: 0;
        color: inherit;
    }

    .bm-adminbar__left>ul>li .dropdown-menu a:hover,
    .bm-adminbar__right>ul>li .dropdown-menu a:hover {
        color: var(--bm-admin-submenu-text-hover);
        background: none;
    }

    .bm-adminbar__right a img {
        display: block;
        overflow: hidden;
        -o-object-fit: cover;
        object-fit: cover;
        border-radius: 50%;
        width: 22px;
        height: 22px;
    }

    /* Custom Dropdown Menu Cấp 2 & Phân cách */
    .bm-adminbar .dropdown-menu li {
        position: relative; /* Gốc tọa độ cho submenu cấp 2 */
    }

    /* Đường gạch phân cách */
    .bm-adminbar .dropdown-menu .dropdown-divider {
        height: 1px;
        margin: 6px 0;
        overflow: hidden;
        background-color: rgba(255, 255, 255, 0.2);
        border: none;
    }

    /* Mũi tên chỉ sang phải đối với menu có submenu cấp 2 */
    .bm-adminbar .dropdown-menu li.has-submenu > a::after {
        content: "\f105"; /* Icon angle-right của FontAwesome */
        font-family: "Font Awesome 6 Free";
        font-weight: 900;
        margin-left: auto;
        padding-left: 10px;
        font-size: 12px;
        color: #888;
    }

    /* Submenu cấp 2 ẩn mặc định */
    .bm-adminbar .dropdown-menu li .dropdown-submenu {
        display: none;
        position: absolute;
        top: 0;
        left: 100%; /* Hiển thị phía bên phải menu cha */
        margin: 0;
        padding: 6px 0;
        background: var(--bm-admin-submenu-bg);
        min-width: 160px;
        width: max-content;
        list-style: none;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
        z-index: 1001;
    }

    /* Hover vào menu cha cấp 1 thì hiển thị menu con cấp 2 */
    .bm-adminbar .dropdown-menu li:hover > .dropdown-submenu {
        display: block;
    }

    /* Màu mặc định (Default Theme) */
    :root {
        --bm-admin-sidebar-bg: #1e1e1e;
        --bm-admin-sidebar-active-bg: #3858e9;
        --bm-admin-sidebar-hover-bg: #3858e9;
        --bm-admin-icon-color: #FFFFFF;
        --bm-admin-icon-svg: brightness(0) saturate(100%) invert(100%) sepia(0%) saturate(0%) hue-rotate(181deg) brightness(109%) contrast(101%);
        --bm-admin-icon-svg-hover: brightness(0) saturate(100%) invert(100%) sepia(0%) saturate(0%) hue-rotate(181deg) brightness(109%) contrast(101%);
        --bm-admin-icon-svg-active: brightness(0) saturate(100%) invert(100%) sepia(0%) saturate(0%) hue-rotate(181deg) brightness(109%) contrast(101%);
        --bm-admin-text: #FFFFFF;
        --bm-admin-text-hover: #FFFFFF;
        --bm-admin-text-active: #FFFFFF;
        --bm-admin-submenu-bg: rgb(12.15, 12.15, 12.15);
        --bm-admin-submenu-text: rgb(187.5, 187.5, 187.5);
        --bm-admin-submenu-text-hover: #7b90ff;
        --bm-admin-submenu-text-active: #FFFFFF;
        --bm-admin-collapse-button-text: #FFFFFF;
        --bm-admin-badge-bg: #3858e9;
        --bm-admin-badge-bg-hover: rgb(12.15, 12.15, 12.15);
        --bm-admin-theme-color: #3858e9;
        --bm-admin-theme-color-darker-10: #2145e6;
        --wp-admin-border-width-focus: 2px;
    }
</style>
<?php
$user = \BmAdmin\Core\Services\BmAuth::user();
$user_name = $user ? $user->display_name : (session('user_name') ?? 'Khách');
$avatar_url = $user && $user->avatar ? upload_url($user->avatar) : bm_admin_directory_uri('html/dist/images/default-avatar.png');
?>
<div class="bm-adminbar">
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
                        <a href="<?= admin_url('theme'); ?>"><?= __('admin::global.Giao diện') ?></a>
                    </li>
                    <li>
                        <a href="<?= admin_url('menu');; ?>">Menus</a>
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