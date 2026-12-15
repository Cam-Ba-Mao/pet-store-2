<?php
    $lang = frontend_locale();
?>
<header class="bm-header">
    <div class="bm-header__wrap">
        <div class="bm-header__mobile d-lg-none">
            <div class="bm-header__mobile--wrap">
                <div class="bm-header-toggler">
                    <div class="bm-header-toggler__icon"><span></span></div>
                </div>
            </div>
        </div>
        <div class="bm-header__desktop">
            <div class="bm-header__desktop--wrap">
                <a class="brand-logo" href="<?= home_url(); ?>" aria-label="logo-header">
                    <?= responsiveImage(get_template_directory_uri().'/html/dist/images/logo-white.png', [
                        'alt' => 'logo-header-white',
                        'class' => 'is-white',
                        'sizes' => [120, 180, 238, 360, 480],
                        'sizes_attr' => '(max-width: 480px) 50vw, 238px',
                        'quality' => 90,
                        'webp' => true,
                        'fetchpriority' => 'high', // logo nên ưu tiên tải
                        'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                    ]) ?>

                    <?= responsiveImage(get_template_directory_uri().'/html/dist/images/logo-color.png', [
                        'alt' => 'logo-header-color',
                        'class' => 'is-color',
                        'sizes' => [120, 180, 238, 360, 480],
                        'sizes_attr' => '(max-width: 480px) 50vw, 238px',
                        'quality' => 90,
                        'webp' => true,
                        'fetchpriority' => 'high',
                        'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                    ]) ?>
                </a>
                <div class="bm-header__desktop--left">
                    <?= bm_nav_menu([
                        'theme_location' => 'header'
                    ]); ?>
                    <div class="bm-header__cta">
                        <button class="bm-btn-search" aria-label="search">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="6"></circle>
                            <path d="M21 21l-4.35-4.35"></path>
                            </svg>
                        </button>
                        <?php
                            $cart = bm_cart()->getCartSummary();
                            $pageID = get_page_id_by_template('page-templates/cart');
                            $linkCart = $pageID ? get_page_link($pageID) : '/'; 
                        ?>
                        <?php if(is_page_template('page-templates/checkout')): ?>
                        <a href="<?= $linkCart; ?>" class="bm-btn-cart bm-badge" data-count="<?= $cart['total_quantity'] ?>" aria-label="cart">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 3h2l1.6 9.6A2 2 0 0 0 8.5 15h8.9a2 2 0 0 0 1.95-1.6L21 6H6"></path>
                                <circle cx="10" cy="20" r="1.5"></circle>
                                <circle cx="18" cy="20" r="1.5"></circle>
                            </svg>
                        </a>
                        <?php else: ?>
                            <button class="bm-btn-cart bm-badge" id="bm-btn-cart" data-count="<?= $cart['total_quantity'] ?>" aria-label="cart">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M3 3h2l1.6 9.6A2 2 0 0 0 8.5 15h8.9a2 2 0 0 0 1.95-1.6L21 6H6"></path>
                                    <circle cx="10" cy="20" r="1.5"></circle>
                                    <circle cx="18" cy="20" r="1.5"></circle>
                                </svg>
                            </button>
                        <?php endif; ?>
                        <div class="bm-account-dropdown bm-dropdown">
                            <button class="bm-dropdown-toggle bm-badge1" data-count="5" aria-label="account">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                    <!-- Đầu -->
                                    <circle cx="12" cy="7" r="4" />
                                    <!-- Vai -->
                                    <path d="M3.5 21c1-4.5 4.5-6.5 8.5-6.5h0c4 0 7.5 2 8.5 6.5" />
                                </svg>
                            </button>
                            <div class="bm-dropdown-menu">
                                <?php
                                    $user = \BmAdmin\Core\Services\BmAuth::user();
                                    $user_name = $user ? $user->display_name : (session('user_name') ?? 'Khách');
                                    $avatar_url = $user && $user->avatar ? upload_url($user->avatar) : bm_admin_directory_uri('html/dist/images/default-avatar.png');
                                    $pageLoginID = get_page_id_by_template('page-templates/login');
                                    $pageRegisterID = get_page_id_by_template('page-templates/register');
                                    $linkLogin = $pageLoginID ? get_page_link($pageLoginID) : '';
                                    $linkRegister = $pageRegisterID ? get_page_link($pageRegisterID) : '';
                                ?>
                                <?php if(!$user): ?>
                                <div class="bm-account-menu__group-cta">
                                    <a class="bm-btn bm-btn-primary" href="<?= $linkLogin ?>"><?= __('theme::my-account.login'); ?></a>
                                    <a class="bm-btn bm-btn-outline-primary" href="<?= $linkRegister ?>"><?= __('theme::my-account.register'); ?></a>
                                </div>
                                <?php else: ?>
                                <div class="bm-account-menu">
                                    <div class="bm-account-menu__name"><?= __('theme::my-account.hi'). ' ' . $user_name; ?>
                                        <img width="25" src="<?= $avatar_url; ?>" alt="<?= $user_name; ?>">
                                    </div>
                                    <div class="bm-account-menu__divider"></div>
                                    <div class="bm-account-menu__links">
                                        <?php
                                        $pageAccount = get_page_by_template('page-templates/my-account');
                                        $link = $pageAccount ? get_page_link($pageAccount['id']) : '';

                                        $pages = [
                                            [
                                                'img'  => 'orders',
                                                'query_string'=> $lang === 'vi' ? 'don-hang-cua-toi' : 'my-order',
                                                'title'=> __('theme::my-account.my_order'),
                                            ],
                                            [
                                                'img'  => 'address',
                                                'query_string'=> $lang === 'vi' ? 'dia-chi-giao-hang' : 'address',
                                                'title'=> __('theme::my-account.address'),
                                            ],
                                            [
                                                'img'  => 'password',
                                                'query_string'=> $lang === 'vi' ? 'doi-mat-khau' : 'change-password',
                                                'title'=> __('theme::my-account.change_password'),
                                            ],
                                        ];

                                        // Lấy tham số hiện tại
                                        $currentPage = $_GET['page'] ?? null;
                                        $currentUrl  = strtok($_SERVER['REQUEST_URI'], '?'); // URL không có query
                                        ?>
                                        <?php if(!empty($pageAccount)): ?>
                                        <a href="<?= $link; ?>" class="<?= !$currentPage && is_current_page($pageAccount['id']) ? 'active' : '' ?>">
                                            <div class="bm-account-menu__links--icon">
                                                <img src="<?= get_template_directory_uri().'/html/dist/images/account/icon-tab/account.svg'; ?>" alt="">
                                            </div><?= $pageAccount['title'] ?>
                                        </a>

                                        <?php foreach($pages as $p): ?>
                                            <a href="<?= $link.'?page='.$p['query_string']; ?>" class="<?= $currentPage === $p['query_string'] ? 'active' : '' ?>">
                                                <div class="bm-account-menu__links--icon">
                                                    <img src="<?= get_template_directory_uri().'/html/dist/images/account/icon-tab/'.$p['img'].'.svg'; ?>" alt="">
                                                </div><?= $p['title'] ?>
                                            </a>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="bm-account-menu__divider"></div>
                                    <ul class="bm-account-menu__links">
                                        <a href="<?= $link.'?action=logout'; ?>"><?= __('theme::my-account.logout') ?></a>
                                    </ul>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php 
                        if (function_exists('get_translated_url') && function_exists('pll_get_languages_data')): 
                            $pllData = pll_get_languages_data();
                            $activeLanguages = $pllData['collection']; // Lấy toàn bộ các ngôn ngữ đang kích hoạt từ DB
                            $currentLang = frontend_locale(); // Hoặc biến $lang hiện tại của bạn
                        ?>
                            <div class="bm-header__language">
                                <div class="bm-dropdown">
                                    <button class="bm-dropdown-toggle" type="button">
                                        <img src="<?= get_template_directory_uri().'/html/dist/images/language-' . $currentLang . '.png'; ?>" alt="<?= strtoupper($currentLang) ?>" width="28px" height="20px">
                                    </button>
                                    
                                    <ul class="bm-dropdown-menu">
                                        <?php foreach ($activeLanguages as $langObj): ?>
                                            <?php $lng = $langObj->code; // ví dụ: 'vi', 'en', 'ja' ?>
                                            
                                            <?php if ($lng !== $currentLang): ?>
                                                <?php $translatedUrl = get_translated_url($lng); ?>
                                                <?php if ($translatedUrl): ?>
                                                    <li class="bm-dropdown-item lang-item-<?= $lng ?>">
                                                        <a href="<?= $translatedUrl ?>">
                                                            <img src="<?= get_template_directory_uri().'/html/dist/images/language-' . $lng . '.png'; ?>" alt="<?= strtoupper($lng) ?>" width="28px" height="20px">
                                                            <!-- <?= strtoupper($lng) ?> -->
                                                        </a>
                                                    </li>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<div class="bm-bottom-navigation">
    <ul> 
        <li class="<?= is_front_page() ? 'active' : '' ?>">
            <a href="<?= home_url(); ?>">
                <img src="<?= get_template_directory_uri(); ?>/html/dist/images/bottom-navigation/home-dash.svg" alt="Home">
                <span><?= __('theme::header.home') ?: 'Trang chủ'; ?></span>
            </a>
        </li>

        <li>
            <a href="#">
                <img src="<?= get_template_directory_uri(); ?>/html/dist/images/bottom-navigation/grid-web.svg" alt="Category">
                <span><?= __('theme::header.category') ?: 'Danh mục'; ?></span>
            </a>
        </li>
                                                
        <li class="<?= is_page_template('page-templates/cart') ? 'active' : '' ?>">
            <a class="bm-badge cart" href="<?= $linkCart; ?>" data-count="<?= $cart['total_quantity'] ?>">
                <img src="<?= get_template_directory_uri(); ?>/html/dist/images/bottom-navigation/shopping-bag.svg" alt="Cart">
                <span><?= __('theme::header.cart') ?: 'Giỏ hàng'; ?></span>
            </a>
        </li>

        <li>
            <a class="bm-badge notif" href="#" data-count="5">
                <img src="<?= get_template_directory_uri(); ?>/html/dist/images/bottom-navigation/chat-dots.svg" alt="Notification">
                <span><?= __('theme::header.notification') ?: 'Thông báo'; ?></span>
            </a>
        </li>

        <li class="<?= is_page_template('page-templates/my-account') ? 'active' : '' ?>">
            <?php 
                $profileLink = $user ? (get_page_link(get_page_id_by_template('page-templates/my-account')) ?: '#') : $linkLogin;
            ?>
            <a href="<?= $profileLink; ?>">
                <img src="<?= get_template_directory_uri(); ?>/html/dist/images/bottom-navigation/user.svg" alt="Account">
                <span>
                    <?= $user 
                        ? (__('theme::header.account') ?: 'Cá nhân') 
                        : (__('theme::header.login') ?: 'Đăng nhập'); 
                    ?>
                </span>
            </a>
        </li>
    </ul>
</div>