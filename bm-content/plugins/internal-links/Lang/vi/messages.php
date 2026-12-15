<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
return [
    'plugin_name' => 'Internal Links',
    'all_items' => 'Tất cả Internal Links',
    'add_new' => 'Thêm mới',
    'add_new_item' => 'Thêm mới Internal Link',
    'edit_item' => 'Sửa Internal Link',
    'setting' => 'Thiết lập',
    'no_items' => 'Không tìm thấy internal link nào.',
    'create_success' => 'Internal Link đã được thêm mới.',
    'edit_success' => 'Internal Link đã được cập nhật.',
    'active_success' => '%u Internal Links đã được kích hoạt.',
    'inactive_success' => '%u Internal Links đã ngừng hoạt động.',
    'delete_success' => '%u Internal Links đã được xóa vĩnh viễn.',
    'search_success' => 'Kết quả tìm kiếm: "%s"',
    'save_success' => 'Đã lưu mọi cài đặt.',
];