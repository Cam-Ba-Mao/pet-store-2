<?php
/**
 * Các mục hiện ở Admin → Giao diện → Tùy chỉnh.
 * Lấy giá trị ở giao diện: get_theme_option('hotline')
 *
 * Kiểu (type): text, textarea, url, color, image, number
 */
return [
    'Nhận diện' => [
        'logo' => [
            'label' => 'Logo',
            'type' => 'image',
            'description' => 'Để trống thì dùng logo có sẵn của giao diện.',
        ],
        'logo_white' => [
            'label' => 'Logo màu trắng',
            'type' => 'image',
            'description' => 'Dùng ở chân trang nền tối.',
        ],
        'primary_color' => [
            'label' => 'Màu chủ đạo',
            'type' => 'color',
            'default' => '#d62f2e',
            'description' => 'Màu của nút, giá bán và liên kết. Chọn màu đủ đậm để chữ trắng trên nút dễ đọc.',
        ],
        'topbar_text' => [
            'label' => 'Dòng thông báo trên cùng',
            'type' => 'text',
            'description' => 'Ví dụ: Miễn phí giao hàng cho đơn từ 500.000đ. Để trống thì ẩn.',
        ],
        'footer_about' => [
            'label' => 'Giới thiệu ở chân trang',
            'type' => 'textarea',
            'default' => 'Thức ăn, phụ kiện và đồ chăm sóc cho chó mèo.',
        ],
    ],
    'Liên hệ' => [
        'hotline' => ['label' => 'Số điện thoại', 'type' => 'text', 'default' => '0773 525 232'],
        'hotline_2' => ['label' => 'Số điện thoại 2', 'type' => 'text', 'default' => '0333 14 1992'],
        'email' => ['label' => 'Email', 'type' => 'text', 'default' => 'petstore@gmail.com'],
        'address' => [
            'label' => 'Địa chỉ',
            'type' => 'textarea',
            'default' => '118/69 Liên khu 5-6, Phường Bình Hưng Hòa B, Quận Bình Tân, TP. Hồ Chí Minh',
        ],
        'map_url' => ['label' => 'Đường dẫn Google Maps', 'type' => 'url'],
        'hours' => [
            'label' => 'Giờ mở cửa',
            'type' => 'text',
            'default' => '9h - 22h tất cả các ngày trong tuần',
        ],
    ],
    'Mạng xã hội' => [
        'facebook' => ['label' => 'Facebook', 'type' => 'url', 'description' => 'Để trống mục nào thì ẩn biểu tượng mục đó.'],
        'instagram' => ['label' => 'Instagram', 'type' => 'url'],
        'youtube' => ['label' => 'YouTube', 'type' => 'url'],
        'zalo' => ['label' => 'Zalo', 'type' => 'url', 'description' => 'Ví dụ: https://zalo.me/0773525232'],
        'messenger' => ['label' => 'Messenger', 'type' => 'url', 'description' => 'Ví dụ: https://m.me/ten-trang'],
    ],
    'Trang chủ' => [
        'home_products' => [
            'label' => 'Số sản phẩm mỗi lần hiện',
            'type' => 'number',
            'default' => 8,
        ],
    ],
];
