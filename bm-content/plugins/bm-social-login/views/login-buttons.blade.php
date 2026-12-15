@if($googleEnabled || $zaloEnabled)
<div class="bm-social-login">
    <div class="bm-social-login__wrap">
        @if($googleEnabled)
            <script>
                window.GOOGLE_CLIENT_ID = "{{ get_option('bm_sl_google_client_id') }}";
                window.REDIRECT_URI =  "{{ url('bm-login/auth/google-login') }}";
                window.BM_USE_POPUP = {{ get_option('bm_sl_change_popup', 0) }};
            </script>
            <button class="bm-btn-login google" id="bm-ggLogin" data-url="{{ url('/bm-login/auth/google-login') }}">
                <img src="{{ plugin_url('bm-social-login/assets/images/login/icon-login-google.svg') }}" alt="icon-login-google">
                <span>Đăng nhập với Google</span>
            </button>
        @endif

        @if($zaloEnabled)
            <a class="bm-btn-login zalo" href="{{ url('/bm-login/zalo') }}">
                <img src="{{ plugin_url('bm-social-login/assets/images/login/icon-login-zalo.svg') }}" alt="icon-login-zalo">
                <span>Đăng nhập với Zalo</span>
            </a>
        @endif
    </div>
    {{-- <div class="bm-social-login__text">Hoặc</div> --}}
</div>
@endif