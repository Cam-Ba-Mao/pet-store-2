<?php
    // Theme có popup giỏ hàng ở mọi trang nên cần CSS/JS của cửa hàng ở mọi trang
    add_filter('woocommerce_load_assets', fn () => true);

    add_action('head_styles', function() {
        $minifyCss = '';
        $filesCSS = [            
            // 'html/dist/css/jquery.scrollbar.css',
            'html/dist/css/aos.css',
            'html/dist/css/swiper-bundle.min.css',
            'html/dist/css/locomotive-scroll.css',
            'html/dist/css/bm-lib.css',
            'html/dist/css/main.min.css',
        ];
    
        $context = stream_context_create([
            "ssl" => [
                "verify_peer"      => false,
                "verify_peer_name" => false,
            ],
        ]);
        
        $lastModified = 0;
        foreach ($filesCSS as $src) {
            $filePath = get_template_directory().$src;
            
            if (file_exists($filePath)) {
                $lastModified = max($lastModified, filemtime($filePath));
                $minifyCss .= mb_convert_encoding(file_get_contents($filePath, false, $context), 'UTF-8', 'auto');
            }
        }
    
        // Thay đổi đường dẫn font và image
        $search = ['../fonts', '../images/'];
        $replace = [get_template_directory_uri() . '/html/dist/fonts/', get_template_directory_uri() . '/html/dist/images/' . '/'];
        $minifyCss = str_replace($search, $replace, $minifyCss);
    
        $hash = md5($minifyCss . $lastModified);
        echo '<style type="text/css" data-version="' . $hash . '">' . $minifyCss . '</style>' . "\n";

    });

    add_action('footer_scripts', function() {
        // bm_enqueue_script('jquery',  get_template_directory_uri() . '/html/dist/js/jquery.min.js', true);
        // bm_enqueue_script('jquery-scrollbar', get_template_directory_uri() . '/html/dist/js/jquery.scrollbar.js', true);
        bm_enqueue_script('aos', get_template_directory_uri() . '/html/dist/js/aos.js', true);
        bm_enqueue_script('locomotive-scroll', get_template_directory_uri() . '/html/dist/js/locomotive-scroll.min.js', true);
        bm_enqueue_script('swiper', get_template_directory_uri() . '/html/dist/js/swiper-bundle.min.js', true);
        bm_enqueue_script('bm-lib', get_template_directory_uri() . '/html/dist/js/bm-lib.js', true);
        bm_enqueue_script('main', get_template_directory_uri() . '/html/dist/js/main.min.js', true);
        // $filesJS = [
        //     'html/dist/js/jquery.min.js',
        //     'html/dist/js/popper.min.js',
        //     'html/dist/js/bootstrap.min.js',
        //     'html/dist/js/bundle.min.js',
        //     'html/dist/js/main.min.js',
        // ];

        // $lastModified = 0;
        // $combinedJS = '';

        // foreach ($filesJS as $src) {
        //     $filePath = get_template_directory().$src;
        //     if (file_exists($filePath)) {
        //         $lastModified = max($lastModified, filemtime($filePath));
        //         $combinedJS .= file_get_contents($filePath) . "\n";
        //     }
        // }

        // // Thêm hash để cache-busting (giống CSS)
        // $hash = md5($combinedJS . $lastModified);
        // echo '<script type="text/javascript" data-version="' . $hash . '">' . $combinedJS . '</script>' . "\n";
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