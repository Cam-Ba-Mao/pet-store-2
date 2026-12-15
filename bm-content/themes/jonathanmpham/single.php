<?php
get_header();
    if (post_password_required($post, 'post')) {
        // Bài viết BỊ KHÓA: Chỉ render duy nhất Form nhập mật khẩu
        echo get_the_password_form($post, 'post');
    } else
    {
        do_action('bm_content_post_single', $post);
    }
get_footer();

