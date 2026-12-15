<!DOCTYPE html>
<html lang="<?= frontend_html_locale(); ?>">
    <head>
        <?= bm_head(); ?>   
        <meta name="csrf-token" content="<?= csrf_token() ?>">   
        <script>
            function clearCache301() {
                // 1. Danh sách các slug URL cũ mà bạn vừa đổi từ 301 sang 302 trong Admin
                // (Bạn có thể tự điền các link hay bị dính vào đây)
                const urlsToClear = [
                    'abc',
                    // 'danh-muc/san-pham-cu',
                    // 'tin-tuc/bai-viet-cu'
                ];

                // 2. Chạy vòng lặp ép trình duyệt gọi ngầm để xóa cache
                urlsToClear.forEach(function(path) {
                    // Tạo URL đầy đủ
                    const targetUrl = window.location.origin + '/' + path;

                    // Gọi ngầm (Fetch) ép buộc bỏ qua cache 301 cũ
                    fetch(targetUrl, {
                        method: 'GET',
                        cache: 'reload', // Biến này bắt trình duyệt XÓA CACHE 301 cũ trên máy để hỏi server
                        mode: 'cors'
                    })
                    .then(() => {
                        console.log('Đã gỡ bom cache 301 cho URL: ' + path);
                    })
                    .catch(err => console.log('Không gọi được tới server:', err));
                });
            }

            document.addEventListener("DOMContentLoaded", function() {
                // clearCache301();
            });
        </script> 
    </head>
    <body <?php body_class(); ?>>
        <?php bm_body_open(); ?>
        <div class="bm-container">
            <!-- START HEADER-->
            <?php do_action('bm_content_page_header_before'); ?>
            <?php do_action('bm_content_page_header'); ?>
            <?php do_action('bm_content_page_header_after'); ?>
            <!-- CLOSE HEADER-->
            <!-- START CONTENT-->
            <main class="bm-content">
                