<?php
    class BM_CORE {
        function __construct()
        {
            BM_CORE::load("hook_default");
            BM_CORE::load("default");
            BM_CORE::load("home");
            BM_CORE::load("about");
            BM_CORE::load("contact");
            BM_CORE::load("blog");
            BM_CORE::load("single");
            BM_CORE::load("search");
            BM_CORE::load("404");
            // Trang sản phẩm và cửa hàng do plugin woocommerce hiển thị, nạp thêm ở đây sẽ hiện hai lần
            BM_CORE::load("register");
            BM_CORE::load("login");
            BM_CORE::load("forgot-password");
            BM_CORE::load("my-account");
        }

        public static function init() {
            
        }

        public static function load($filename, $dir="classes") {
            require_once(get_template_directory()."/$dir/$filename.php");
        }
    }

    new BM_CORE;