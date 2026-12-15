<?php
    get_header();

        // Lấy ID page từ config hoặc biến hiện tại
        $pageId = config('current_page_id') ?? $id; 
        $page = get_page($pageId);

        // Nếu bị khóa -> Hiển thị Form nhập pass
        if (post_password_required($page, 'page')) {
            echo get_the_password_form($page, 'page');
        } else {
            // Nếu không khóa (hoặc đã giải khóa) -> Bắn hook render bình thường
            do_action('bm_content_page_default', $pageId);
        }

    get_footer();