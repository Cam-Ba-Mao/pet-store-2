<?php
// add_action('bm_head', function() {
//     bm_enqueue_style('fontawesome', get_template_directory_uri() . '/html/dist/font-awesome/css/fontawesome.min.css', true, ['preload' => true]);
//     bm_enqueue_style('solid', get_template_directory_uri() . '/html/dist/font-awesome/css/solid.min.css', true, ['preload' => true]);
//     bm_enqueue_style('brands', get_template_directory_uri() . '/html/dist/font-awesome/css/brands.min.css', true, ['preload' => true]);

//     $minifyCss = '';
//     $filesCSS = [            
//         'html/dist/css/locomotive-scroll.css',
//         'html/dist/css/bm-lib.css',
//         'html/dist/css/main.min.css',
//     ];

//     $context = stream_context_create([
//         "ssl" => [
//             "verify_peer"      => false,
//             "verify_peer_name" => false,
//         ],
//     ]);
    
//     $lastModified = 0;
//     foreach ($filesCSS as $src) {
//         $filePath = get_template_directory().$src;
        
//         if (file_exists($filePath)) {
//             $lastModified = max($lastModified, filemtime($filePath));
//             $minifyCss .= mb_convert_encoding(file_get_contents($filePath, false, $context), 'UTF-8', 'auto');
//         }
//     }

//     // Thay đổi đường dẫn font và image
//     $search = ['../fonts', '../images/'];
//     $replace = [get_template_directory_uri() . '/html/dist/fonts/', get_template_directory_uri() . '/html/dist/images/' . '/'];
//     $minifyCss = str_replace($search, $replace, $minifyCss);

//     $hash = md5($minifyCss . $lastModified);
//     echo '<style type="text/css" data-version="' . $hash . '">' . $minifyCss . '</style>' . "\n";

// });

// 1. Preload font trực tiếp vào <head>
add_action('bm_head', function() {
    $fontPath = get_template_directory_uri() . '/html/dist/font-awesome/webfonts/';
    echo '<link rel="preload" href="' . $fontPath . 'fa-solid-900.woff2" as="font" type="font/woff2" crossorigin>' . "\n";
    echo '<link rel="preload" href="' . $fontPath . 'fa-brands-400.woff2" as="font" type="font/woff2" crossorigin>' . "\n";
});

// 2. Enqueue CSS (Ghi thẳng vào Queue, bm_head sẽ tự in ra)
bm_enqueue_style('fontawesome', get_template_directory_uri() . '/html/dist/font-awesome/css/fontawesome.min.css', true);
bm_enqueue_style('solid', get_template_directory_uri() . '/html/dist/font-awesome/css/solid.min.css', true);
bm_enqueue_style('brands', get_template_directory_uri() . '/html/dist/font-awesome/css/brands.min.css', true);
bm_enqueue_style('locomotive-scroll', get_template_directory_uri() . '/html/dist/css/locomotive-scroll.css', true);
bm_enqueue_style('lib', get_template_directory_uri() . '/html/dist/css/bm-lib.css', true);
bm_enqueue_style('main-style', get_template_directory_uri() . '/html/dist/css/main.min.css', true);

// 3. Enqueue JS (Ghi thẳng vào Queue, bm_footer sẽ tự in ra)
bm_enqueue_script('locomotive-scroll', get_template_directory_uri() . '/html/dist/js/locomotive-scroll.min.js', true);
bm_enqueue_script('bm-lib', get_template_directory_uri() . '/html/dist/js/bm-lib.js', true);
bm_enqueue_script('sticky-sidebar', get_template_directory_uri() . '/html/dist/js/sticky-sidebar.min.js', true);
bm_enqueue_script('main', get_template_directory_uri() . '/html/dist/js/scripts.min.js', true);

// 4. Các action layout giữ nguyên
add_action('bm_content_page_header', function() {
    get_template_part('template-parts/header/header-main');
    get_template_part('template-parts/header/header-search');
});

add_action('bm_content_page_footer', function() {
    get_template_part('template-parts/footer/footer-main');
    // get_template_part('template-parts/footer/footer-hotline');
    get_template_part('template-parts/footer/footer-scrolltop');
});