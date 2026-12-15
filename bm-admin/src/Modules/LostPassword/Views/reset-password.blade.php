@extends('admin::layouts.admin_login_layout')
@section('title', $status == 'form' ? 'Thiết lập lại mật khẩu' : 'Đổi mật khẩu thành công')
@section('content')
<script src="{{ bm_admin_directory_uri('html/dist/js/zxcvbn.min.js') }}"></script>
<div class="bm-admin-login">
    <div class="bm-admin-login__logo" style="--logoWidth: 238px;">
        <a href="#" title="{{ get_option('blogname') }}">
            <img alt="{{ get_option('blogname') }}" src="{{ upload_url(get_option('logo')) }}">
        </a>
    </div>
    {!! bm_admin_notice() !!}
    @if ($status == 'sent')
        <div class="bm-admin-notice">
            <div class="bm-admin-notice__content">Mật khẩu của bạn đã được đặt lại. <a href="{{ url('bm-login') }}">Đăng nhập</a></div>
        </div>
    @else
        <div class="bm-admin-notice">
            <div class="bm-admin-notice__content">Nhập mật khẩu mới của bạn bên dưới hoặc tạo một mật khẩu.</div>
        </div>
        <div class="bm-admin-login__wrapper">
            <form action="{{ url('bm-login/reset-password') }}" method="post" accept-charset="utf-8">
                @csrf
                <input type="hidden" name="reset_token" value="{{ $token }}">
                <div class="bm-field-container">
                    <div class="bm-form-field field-pwd">
                        <label class="bm-field-label" for="reset-pwd">Mật khẩu mới</label>
                        <div class="bm-form-field__wrap">
                            <input class="bm-form-control check-pwd" type="text" id="reset-pwd" name="reset_pwd" value="" tabindex="2">
                            <button class="button-eye show-pwd" type="button" tabindex="3">
                                <i class="fa fa-eye-slash"></i>
                            </button>
                        </div>
                        <div id="pass-strength-result"></div>
                        <p class="bm-description">Gợi ý: Mật khẩu phải có ít nhất 12 ký tự. Để nâng cao độ bảo mật, sử dụng chữ in hoa, in thường, chữ số và các ký tự đặc biệt như ! " ? $ % ^ &amp; ).</p>
                    </div>
                    <div class="bm-form-field field-btn">
                        <button class="bm-btn bm-generate-pw" type="button">Tạo mật khẩu</button>
                        <div class="bm-form-field__wrap">
                            <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">Lưu mật khẩu</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div class="bm-admin-login__lostpassword">
            <a href="{{ url('bm-login') }}">Đăng nhập</a>
        </div>
    @endif
    <div class="bm-admin-login__backtoblog">
        <a href="{{ home_url() }}">← Quay lại {{ get_option('blogname') }}</a>
    </div>
</div>
@endsection