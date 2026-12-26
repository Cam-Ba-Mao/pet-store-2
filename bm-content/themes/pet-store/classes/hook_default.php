<?php
    // Theme có popup giỏ hàng ở mọi trang nên cần CSS/JS của cửa hàng ở mọi trang
    add_filter('woocommerce_load_assets', fn () => true);

    // CSS/JS chung của theme. Swiper, bm-lib và giỏ hàng do plugin woocommerce nạp trước (độ ưu tiên 5),
    // CSS/JS của từng trang nạp sau (10)
    add_action('bm_head', function () {
        $dist = get_template_directory_uri() . '/html/dist/';
        bm_enqueue_style('petstore-main', $dist . 'css/main.min.css', true, [], 6);
        // Dòng sản phẩm và ô số lượng trong popup giỏ hàng, trang nào cũng có
        bm_enqueue_style('petstore-sections', $dist . 'css/pages/general-sections.min.css', true, [], 6);
        bm_enqueue_script('petstore-main', $dist . 'js/main.min.js', true, [], 6);
    });

    add_action('bm_content_page_header', function() {
        get_template_part('template-parts/header/header-main');
        get_template_part('template-parts/header/header-search');
    });
    
    add_action('bm_content_page_footer', function() {
        $cart = bm_cart()->getCartSummary();
        get_template_part('template-parts/common/cart-popup', ['cart' => $cart]);
        get_template_part('template-parts/footer/footer-top');
        get_template_part('template-parts/footer/footer-main');
        get_template_part('template-parts/footer/footer-hotline');
        get_template_part('template-parts/footer/footer-scrolltop');
        // get_template_part('template-parts/common/dark-mode');
    });