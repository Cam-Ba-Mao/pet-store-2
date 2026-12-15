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
            <!-- Header / Navbar -->
            <header class="header" id="header">
                <div class="container">
                    <nav class="navbar">
                        <a href="#" class="logo">
                            <i class="fa-solid fa-cube"></i> NovaTech
                        </a>

                        <ul class="nav-menu" id="nav-menu">
                            <li><a href="#home" class="nav-link">Trang chủ</a></li>
                            <li><a href="#services" class="nav-link">Dịch vụ</a></li>
                            <li><a href="#about" class="nav-link">Giới thiệu</a></li>
                            <li><a href="#contact" class="nav-link">Liên hệ</a></li>
                            <li><a href="#contact" class="btn btn-primary">Bắt đầu ngay</a></li>
                        </ul>

                        <div class="hamburger" id="hamburger">
                            <i class="fa-solid fa-bars"></i>
                        </div>
                    </nav>
                </div>
            </header>
            <?php do_action('bm_content_page_header_after'); ?>
            <!-- CLOSE HEADER-->
            <!-- START CONTENT-->
            <main class="bm-content">
                