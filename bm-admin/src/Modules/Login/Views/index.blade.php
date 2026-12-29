@extends('admin::layouts.admin_login_layout')
@section('title', 'Đăng nhập')
@section('content')
<div class="bm-admin-login">
    <div class="bm-admin-login__logo" style="--logoWidth: 238px;">
        <a href="<?= url('/') ?>" title="{{ get_option('blogname') }}">
            <img alt="{{ get_option('blogname') }}" src="{{ upload_url(get_option('logo')) }}">
        </a>
    </div>
    {!! bm_admin_notice() !!}
    <div class="bm-admin-login__wrapper">
        {!! do_action('bm_admin_login_social_buttons') !!}
        <form action="{{ url('bm-login') }}" method="post" accept-charset="utf-8">
            @csrf
            <div class="bm-field-container">
                <div class="bm-form-field">
                    <label class="bm-field-label" for="log">Tên người dùng hoặc Địa chỉ Email</label>
                    <input class="bm-form-control" id="log" type="text" name="log" value="" tabindex="1" autofocus="1" autocomplete="off">
                </div>
                <div class="bm-form-field field-pwd">
                    <label class="bm-field-label" for="pwd">Mật khẩu</label>
                    <div class="bm-form-field__wrap">
                        <input class="bm-form-control" id="pwd" type="password" name="pwd" value="" tabindex="2">
                        <button class="button-eye" type="button">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                </div>
                @if ((string) get_option('protect_pass') !== '')
                <div class="bm-form-field field-pwd">
                    <label class="bm-field-label" for="inputProtect">Mật khẩu bảo vệ</label>
                    <div class="bm-form-field__wrap">
                        <input class="bm-form-control" id="inputProtect" type="password" name="inputProtect" value="" tabindex="3">
                        <button class="button-eye" type="button">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                </div>
                @endif
                <div class="bm-form-field field-btn">
                    <label class="bm-field-label">
                        <input type="checkbox" name="rememberme" value="1" tabindex="4">
                        <span>Tự động đăng nhập</span>
                    </label>
                    <div class="bm-form-field__wrap">
                        <button class="bm-btn-submit" type="submit" tabindex="5">Đăng nhập</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="bm-admin-login__lostpassword">
        <a href="{{ url('bm-login/lostpassword') }}">Bạn quên mật khẩu? </a>
    </div>
    <div class="bm-admin-login__backtoblog">
        <a href="{{ home_url() }}">← Quay lại {{ get_option('blogname') }}</a>
    </div>
</div>
@endsection