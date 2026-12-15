@extends('admin::layouts.admin_login_layout')
@section('title', $status == 'form' ? 'Quên mật khẩu' : 'Kiểm tra email của bạn')
@section('content')
<div class="bm-admin-login">
    <div class="bm-admin-login__logo" style="--logoWidth: 238px;">
        <a href="#" title="{{ get_option('blogname') }}">
            <img alt="{{ get_option('blogname') }}" src="{{ upload_url(get_option('logo')) }}">
        </a>
    </div>
    {!! bm_admin_notice() !!}
    @if ($status == 'sent')
        <div class="bm-admin-notice">
            <div class="bm-admin-notice__content">
                Kiểm tra địa chỉ email của bạn để xác nhận bằng liên kết trong email, sau đó truy cập 
                <a href="{{ url('bm-login') }}">trang đăng nhập</a>.
            </div>
        </div>
    @else
        <div class="bm-admin-notice">
            <div class="bm-admin-notice__content">Vui lòng điền tên người dùng hoặc địa chỉ email của bạn. Bạn sẽ nhận được một email với hướng dẫn khôi phục mật khẩu.</div>
        </div>
        <div class="bm-admin-login__wrapper">
            <form action="{{ url('bm-login/lostpassword') }}" method="post" accept-charset="utf-8">
                @csrf
                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="log">Tên người dùng hoặc Địa chỉ Email</label>
                        <input class="bm-form-control" id="log" type="text" name="log" value="" tabindex="1" autofocus="1" autocomplete="off">
                    </div>
                </div>
                <div class="bm-submit-container">
                    <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">Lấy mật khẩu mới</button>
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