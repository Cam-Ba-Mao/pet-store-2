<?php
    // add_action('defalut404_styles', page404Style());
    // add_action('defalut404_scripts', page404Script());

    function page404Style() {
        bm_enqueue_style('404', get_template_directory_uri() . '/html/dist/css/pages/404.min.css', true);
    }

    function page404Script() {
        bm_enqueue_script('404', get_template_directory_uri() . '/html/dist/js/pages/404.min.js', true);
    }
?>
<?php get_header(); ?>
    <section class="bm-404">    
        <div class="container">
            <div class="bm-404__inner">
                <h1 class="bm-title"><?= __('theme::global.404 Not Found') ?></h1>
                <div class="bm-404__desc"> 
                    <p><?= __('theme::global.Trang bạn tìm kiếm không tồn tại') ?></p>
                </div>
                <div class="bm-404__cta">
                    <a class="bm-btn bm-btn-outline" href="<?= home_url(); ?>"><?= __('theme::global.Quay lại trang chủ') ?></a>
                </div>
            </div>
        </div>
    </section>
<?php get_footer(); ?>