<?php
get_header();
    $pageId = $data['id'] ?? get_queried_object_id();
    do_action('bm_content_product_category', $pageId);
get_footer();