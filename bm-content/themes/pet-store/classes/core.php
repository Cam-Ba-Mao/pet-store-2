<?php
    class BM_CORE {
        const FILES = [
            'helpers',
            'hook_default',
            'default',
            'home',
            'about',
            'contact',
            'blog',
            'single',
            'search',
            '404',
            'register',
            'login',
            'forgot-password',
            'my-account',
        ];

        public static function init() {
            foreach (self::FILES as $file) {
                require_once __DIR__ . "/$file.php";
            }
        }
    }

    BM_CORE::init();
