<!DOCTYPE html>
<html lang="<?= frontend_html_locale(); ?>">
    <head>
        <?php bm_head(); ?>   
        <meta name="csrf-token" content="<?= csrf_token() ?>">   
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
                