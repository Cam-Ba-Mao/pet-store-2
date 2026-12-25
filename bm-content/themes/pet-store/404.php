<?php
    // Trang 404 không đi qua Controller nên tự in các thẻ mà Controller vẫn in
    if (!has_action('bm_head', 'page404Head')) {
        function page404Head() {
            echo '<title>' . e(__('theme::error.title') . ' - ' . get_option('blogname')) . "</title>\n";
            echo '<meta charset="UTF-8">' . "\n";
            echo '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n";
            echo '<meta name="robots" content="noindex">' . "\n";
            Page404::style();
        }
        add_action('bm_head', 'page404Head', 1);
    }

    get_header();
?>
<section class="bm-404">
    <div class="container">
        <img src="<?= petstore_dist('images/home/shiba.png') ?>" alt="" width="260" height="260">
        <h1><?= __('theme::error.title') ?></h1>
        <p><?= __('theme::error.desc') ?></p>
        <a class="bm-btn bm-btn-primary" href="<?= home_url() ?>"><?= __('theme::error.back') ?></a>
    </div>
</section>
<?php
    get_footer();
