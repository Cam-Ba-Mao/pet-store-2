<?php
add_action('bm_head', function() {
    // Font Inter & FontAwesome
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">';
});
    
bm_enqueue_style('main-style', get_template_directory_uri() . '/html/style.css', true);
bm_enqueue_script('main', get_template_directory_uri() . '/html/script.js', true);
