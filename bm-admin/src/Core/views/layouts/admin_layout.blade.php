<!DOCTYPE html>
@php 
    // Hàm nguyên bản của WP để lấy metadata của user
    $current_color = get_user_meta(session('user_id'), 'admin_color', true);
@endphp
<html lang="{{ admin_locale() }}" {!! $current_color ? 'data-theme="' . $current_color . '"' : '' !!}>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, maximum-scale=1.0, user-scalable=no">
        <meta name="robots" content="noindex, nofollow">
        @php
            $titleTag = $__env->yieldContent('title', 'Trang quản trị');
            $titleTag = apply_filters('bm_admin_title_tag', $titleTag);
        @endphp
        <title>{!! $titleTag !!}</title>
        <!-- Favicon-->
        <link rel="icon" href="{{ upload_url(get_option('favicon')) }}" type="image/x-icon">
        <!-- Plugins style-->
        @php
            bm_enqueue_style('font-awesome-main', bm_admin_directory_uri('html/dist/font-awesome/css/fontawesome.min.css'), true); 
            bm_enqueue_style('font-awesome-solid', bm_admin_directory_uri('html/dist/font-awesome/css/solid.min.css'), true);
            bm_enqueue_style('font-awesome-brands', bm_admin_directory_uri('html/dist/font-awesome/css/brands.min.css'), true);
            bm_enqueue_style('tooltip', bm_admin_directory_uri('html/dist/css/bm-tooltip.min.css'), true);
            bm_enqueue_style('select', bm_admin_directory_uri('html/dist/css/bm-select.min.css'), true);
            bm_enqueue_style('lib', bm_admin_directory_uri('html/dist/css/bm-lib.min.css'), true);
            bm_enqueue_style('flatpickr', bm_admin_directory_uri('html/dist/css/flatpickr.min.css'), true);
            bm_enqueue_style('admin', bm_admin_directory_uri('html/dist/css/admin.min.css'), true);
            do_action('admin_head')
        @endphp
        @php bm_print_styles(); @endphp
        @php
            $file = bm_admin_directory_uri('html/json-lang/jlang-' . admin_locale() . '.json');
            $json = file_exists($file) ? file_get_contents($file) : '{}';
        @endphp
        <script>
            var MODULEJS = '{{ PAGENOW }}';
            var BASE_URL = '{{ url('') }}';
            var UPLOAD_URL = '{{ url('uploads') . '/' }}';
            var bm_vars = {
                "ajax_url" : "{{ url('bm-ajax') }}",
                "csrf_token" : "{{ csrf_token() }}",
                "taxonomy" : "{{ TAXONOMY ?? '' }}",
                "screen_id" : "{{ SCREEN_ID ?? '' }}"
            };
            var ajaxUrl = '{{ request()->url() }}';
            var jLang = @json(
                json_decode(
                    $json, 
                    true
                )
            );
        </script>
    </head>
    @php
        $classes = ['bm-admin'];

        // Nếu có module hiện tại (vd: posts, users)
        if (defined('PAGENOW') && PAGENOW) {
            $classes[] = 'module-' . strtolower(PAGENOW);
        }

        $bodyClass = implode(' ', $classes);
    @endphp
    <body class="{{ $bodyClass }}">
        <!-- START HEADER-->
        @if(View::exists('admin::components.header-admin'))
            @include('admin::components.header-admin')
        @endif
        <!-- CLOSE HEADER-->
        <!-- START SIDEBAR-->
        @if(View::exists('admin::components.sidebar-admin'))
            @include('admin::components.sidebar-admin')
        @endif
        <!-- CLOSE SIDEBAR-->
        <!-- START CONTENT-->
        <main class="bm-admin-main">
            @yield('content')
        </main>
        <!-- CLOSE CONTENT-->
        <!-- START FOOTER-->
        @if(View::exists('admin::components.footer-admin'))
            @include('admin::components.footer-admin')
        @endif
        <!-- CLOSE FOOTER-->
        <!-- Modal chọn filemanager -->
        <div class="bm-modal" id="bm-filemanager-modal">
            <div class="bm-modal-dialog" style="max-width: 95vw; height: 85%;">
                <div class="bm-modal-content modal-scrollable" style="height: 85%;">
                    <div class="bm-modal-head">
                        <h2 class="modal-title">BM FileManager</h2>
                        <button class="bm-modal-close" type="button" aria-label="Close">
							<div class="bm-modal-close__icon"></div>
						</button>
                    </div>
                    <div class="bm-modal-body" style="padding: 0;">
                        <iframe id="bm-filemanager-iframe" src="" style="width: 100%; height: 100%; border: none;"></iframe>
                    </div>
                </div>
            </div>
        </div>
        @php 
            // Plugins script
            bm_enqueue_script('flatpickr', bm_admin_directory_uri('html/dist/js/flatpickr.js'), true);
            bm_enqueue_script('Sortable', bm_admin_directory_uri('html/dist/js/Sortable.min.js'), true);
            bm_enqueue_script('select', bm_admin_directory_uri('html/dist/js/bm-select.min.js'), true);
            bm_enqueue_script('lib', bm_admin_directory_uri('html/dist/js/bm-lib.min.js'), true);
            bm_enqueue_script('tooltip', bm_admin_directory_uri('html/dist/js/bm-tooltip.min.js'), true);
            // CKEditor
            bm_enqueue_script('ckeditor', bm_admin_directory_uri('html/dist/editors/ckeditor/ckeditor.js'), true);
            bm_enqueue_script('tinymce', bm_admin_directory_uri('html/dist/editors/tinymce/tinymce.min.js'), true);
            // Template script
            bm_enqueue_script('admin', bm_admin_directory_uri('html/dist/js/admin.min.js'), true);
            do_action('admin_footer')
        @endphp
        @php bm_print_scripts(); @endphp
        @stack('bm_admin_scripts')
    </body>
</html>