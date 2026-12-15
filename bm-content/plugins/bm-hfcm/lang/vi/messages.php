<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
return [
    'no_items' => 'Không tìm thấy snippet nào.',
];