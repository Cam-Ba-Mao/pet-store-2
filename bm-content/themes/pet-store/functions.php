<?php
    require_once(__DIR__."/classes/core.php");
    // require_once(__DIR__."/plugins/bm-fields/bm-fields.php");

    // add_filter('views_edit-page', function($views) {
    //     $views['abc'] = "<a href='".admin_url('page, 'index')."'>Custom View</a>";
    //     return $views;
    // });
    add_action('init', function() {
        // if(is_single()) {
        //     echo "Single";
        // }
        // if(is_front_page()) {
        //     echo "Home";
        // }
        // if(is_page()) {
        //     echo "Page";
        // }

    });

    add_shortcode('abc', function () {
       echo 'Xin chào ABC';
    });
    // use BmAdmin\Core\Services\BmAuth;
    // logger('CART DEBUG', [
    //     'auth' => BmAuth::check(),
    //     'user_id' => session('user_id'),
    //     'session_cart' => session('cart_items'),
    // ]);
