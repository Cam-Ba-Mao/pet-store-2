<!DOCTYPE html>
<html lang="{{ admin_locale() }}">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, maximum-scale=1.0, user-scalable=no">
        <meta name="robots" content="noindex, nofollow">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @php
            $titleTag = $__env->yieldContent('title', 'Trang quản trị');
            $titleTag = apply_filters('bm_admin_title_tag', $titleTag);
        @endphp
        <title>{{ $titleTag }}</title>
        <!-- Favicon-->
        <link rel="icon" href="{{ upload_url(get_option('favicon')) }}" type="image/x-icon">
        <!-- Template syle-->
        @php
            bm_enqueue_style('font-awesome-main', bm_admin_directory_uri('html/dist/font-awesome/css/fontawesome.min.css'), true); 
            bm_enqueue_style('font-awesome-solid', bm_admin_directory_uri('html/dist/font-awesome/css/solid.min.css'), true);
            bm_enqueue_style('font-awesome-brands', bm_admin_directory_uri('html/dist/font-awesome/css/brands.min.css'), true);
            bm_enqueue_style('admin', bm_admin_directory_uri('html/dist/css/admin.min.css'), true);
            do_action('login_head')
        @endphp
        @php bm_print_styles(); @endphp
        <script src="https://accounts.google.com/gsi/client"></script>
        <script>
            var BASE_URL = '{{ url('') }}';
            var UPLOAD_URL = '{{ url('uploads') . '/' }}';
            var bm_vars = {
                "ajax_url" : "{{ url('bm-ajax') }}",
                "csrf_token" : "{{ csrf_token() }}",
            };
            var ajaxUrl = '{{ request()->url() }}';
        </script>
    </head>
    @php
        $classes = ['bm-login'];

        // Nếu có module hiện tại (vd: posts, users)
        if (defined('PAGENOW') && PAGENOW) {
            $classes[] = 'module-' . strtolower(PAGENOW);
        }

        $bodyClass = implode(' ', $classes);
    @endphp
    <body class="{{ $bodyClass }}">
        <!-- START CONTENT-->
        <main class="bm-login-container">
        @yield('content')
        </main>
        <!-- CLOSE CONTENT-->
        <!-- Template script-->
        @php 
            bm_enqueue_script('admin', bm_admin_directory_uri('html/dist/js/admin.min.js'), true);
            do_action('login_footer')
        @endphp
         @php bm_print_scripts(); @endphp
    </body>
</html>