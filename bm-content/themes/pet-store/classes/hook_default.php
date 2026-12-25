<?php
    // Theme có popup giỏ hàng ở mọi trang nên cần CSS/JS của cửa hàng ở mọi trang
    add_filter('woocommerce_load_assets', fn () => true);
    // Màu, chữ, nút, ô nhập đã có trong main.css của theme
    add_filter('woocommerce_load_base', fn () => false);
    add_filter('bm_theme_color', fn () => get_theme_option('primary_color'));

    // CSS/JS chung. Đứng sau cửa hàng (5) và trước CSS/JS của từng trang (10)
    add_action('bm_head', function () {
        bm_enqueue_style('swiper', petstore_dist('css/swiper-bundle.min.css'), true, [], 5);
        bm_enqueue_style('lib', petstore_dist('css/bm-lib.min.css'), true, [], 5);
        bm_enqueue_style('petstore-main', petstore_dist('css/main.min.css'), true, [], 6);
        bm_enqueue_script('swiper', petstore_dist('js/swiper-bundle.min.js'), true, [], 5);
        bm_enqueue_script('lib', petstore_dist('js/bm-lib.min.js'), true, [], 5);
        bm_enqueue_script('petstore-main', petstore_dist('js/main.min.js'), true, [], 6);
    }, 4);

    // Màu chủ đạo chọn trong Giao diện → Tùy chỉnh
    add_action('bm_head', function () {
        $color = get_theme_option('primary_color');
        if (!preg_match('/^#[0-9a-f]{6}$/i', (string) $color) || strtolower($color) === '#d62f2e') {
            return;
        }

        printf(
            '<style>:root:root{--bm-primary:%1$s;--bm-primary-dark:color-mix(in srgb,%1$s 80%%,#000);--bm-primary-soft:color-mix(in srgb,%1$s 9%%,#fff)}</style>' . "\n",
            $color
        );
    }, 50);

    add_action('bm_content_page_header', function () {
        get_template_part('template-parts/header/header-main');
    });

    add_action('bm_content_page_footer', function () {
        if (petstore_has_shop()) {
            woocommerce_get_template('common/cart-popup');
        }
        get_template_part('template-parts/footer/footer-top');
        get_template_part('template-parts/footer/footer-main');
    });
