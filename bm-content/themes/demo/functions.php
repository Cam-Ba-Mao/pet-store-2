<?php
require_once(__DIR__ . "/classes/core.php");

// use BmAdmin\Core\Services\BmAuth;
// logger('CART DEBUG', [
//     'auth' => BmAuth::check(),
//     'user_id' => session('user_id'),
//     'session_cart' => session('cart_items'),
// ]);

// add_filter('the_content', function ($content) {
//     if (empty($content)) return $content;

//     // Pattern 1: Tìm các thẻ <a> trỏ tới file .pdf và thay bằng <object>
//     $pattern = '/<a\s+[^>]*href=["\']([^"\']+\.pdf)["\'][^>]*>(.*?)<\/a>/i';

//     $content = preg_replace_callback($pattern, function ($matches) {
//         $pdfUrl = $matches[1];

//         return sprintf(
//             '<object data="%s" type="application/pdf" width="100%%" height="500px">
//                   Unable to display PDF file. <a href="%s">Download instead</a>.
//                </object>',
//             htmlspecialchars($pdfUrl),
//             htmlspecialchars($pdfUrl)
//         );
//     }, $content);

//     return $content;
// });
// Đăng ký shortcode [pdf url="path/to/file.pdf"]
add_shortcode('pdf', function($attrs) {
    $url = isset($attrs['url']) ? $attrs['url'] : '';
    if (empty($url)) return '';

    return '<object data="' . htmlspecialchars($url) . '" type="application/pdf" width="100%" height="500px">
        Unable to display PDF file. <a href="' . htmlspecialchars($url) . '">Download instead</a>.
    </object>';
});