@extends('admin::layouts.admin_login_layout')
@section('title', 'Xác minh OTP')
@section('content')
<script>
    window.otpResendUrl = "{{ admin_url('otp', 'resend') }}";
    window.otpRemainingSeconds = {{ $remainingSeconds }};
</script>
<div class="bm-admin-login">
    <div class="bm-admin-login__logo" style="--logoWidth: 238px;">
        <a href="<?= url('/') ?>" title="{{ get_option('blogname') }}">
            <img alt="{{ get_option('blogname') }}" src="{{ upload_url(get_option('logo')) }}">
        </a>
    </div>
    {!! bm_admin_notice() !!}
    <div class="bm-admin-login__wrapper">
        <form method="POST" action="{{ admin_url('otp', 'check') }}">
            @csrf
            <div class="bm-field-container">
                <p class="bm-description">Nhập mã 6 chữ số được gửi đến Email</p>
                <div class="bm-field-container">
                    <div class="bm-form-field field-otp">
                        <label class="bm-field-label" for="otp">Mã xác minh</label>
                        <div class="otp-number">
                            <input type="number" name="otp[]" min="0" max="9" inputmode="numeric" required>
                            <input type="number" name="otp[]" min="0" max="9" inputmode="numeric" required>
                            <input type="number" name="otp[]" min="0" max="9" inputmode="numeric" required>
                            <input type="number" name="otp[]" min="0" max="9" inputmode="numeric" required>
                            <input type="number" name="otp[]" min="0" max="9" inputmode="numeric" required>
                            <input type="number" name="otp[]" min="0" max="9" inputmode="numeric" required>
                        </div>
                    </div>
                    <div class="bm-form-field field-btn">
                        <p class="resend-code">
                            <button type="button" class="bm-btn" id="resendBtn" style="{{ $remainingSeconds > 0 ? 'display:none;' : '' }}">
                                Gửi lại mã
                            </button>
                            <span id="countdown" style="{{ $remainingSeconds > 0 ? '' : 'display:none;' }}">
                                Gửi lại mã sau: 10 giây
                            </span> 
                        </p>
                        <div class="bm-form-field__wrap">
                            <input class="bm-btn-submit" type="submit" value="Đăng nhập" tabindex="7">
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection