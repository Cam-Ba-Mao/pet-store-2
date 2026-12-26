<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

// Nạp sau các plugin: khi plugin bm-custom-fields đang tắt thì giao diện vẫn gọi được
// get_field(), get_fields() và nhận về giá trị trống thay vì báo lỗi.

if (!function_exists('get_fields')) {
    function get_fields($objectID, $objectType = 'page') {
        return [];
    }
}

if (!function_exists('get_field')) {
    function get_field($fieldName, $objectID, $objectType = 'page') {
        return '';
    }
}
