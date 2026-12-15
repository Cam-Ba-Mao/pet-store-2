<?php
class BM_CORE {
    public static function init() {
        BM_CORE::load("hook_default");
        BM_CORE::load("default");
        BM_CORE::load("home");
        BM_CORE::load("journal");
        BM_CORE::load("pdf");
        BM_CORE::load("category");
        BM_CORE::load("tag");
        BM_CORE::load("single");
        BM_CORE::load("search");
        BM_CORE::load("404");
    }

    public static function load($filename, $dir="classes") {
        require_once(get_template_directory()."/$dir/$filename.php");
    }
}

BM_CORE::init();