<?php
/**
 * Template Name: Blog Page
 */

get_header();
    do_action('bm_content_post_category', $id);
get_footer();