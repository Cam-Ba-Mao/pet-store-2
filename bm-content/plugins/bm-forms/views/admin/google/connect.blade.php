@extends('admin::layouts.admin_layout')
@section('title', 'Kết nối tài khoản Gmail')
@section('content')
<div class="bm-admin-title">
    <h1>Kết nối tài khoản Gmail</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <div class="google-connect">
        <div class="google-connect__content">
            
            <h3>Kết nối tài khoản Gmail</h3>
            <p>Dùng để gửi email + đẩy dữ liệu lên Google Sheet.</p>
            <p class="bm-description">Vô link <a href="https://console.cloud.google.com/">https://console.cloud.google.com/</a> để cấu hình và lấy thông tin site_key, secret_key.</p>
            <p style="margin: 1rem 0 .5rem;"><strong>Trạng thái kết nối:</strong></p>

            @if(get_option('bm_forms_google_refresh_token'))
                <p class="connect-notice connected">
                    ✔ Đã kết nối tài khoản: <strong>{{ get_option('bm_forms_google_connected_email') }}</strong>
                </p>
                <a href="{{ admin_url(TAXONOMY, 'googlesheet', 'disconnect') }}" class="bm-btn">Hủy kết nối</a>
            @else
                <p class="connect-notice not-connected">✘ Chưa kết nối</p>
                <a href="{{ $authUrl }}" class="bm-btn">Kết nối</a>
            @endif
        </div>
    </div>
</div>
<style>
    .google-connect {
        background: #fff;
        padding: 20px;
        border: 1px solid #ddd;
    }

    .connect-notice {
        margin-bottom: 1rem;
        border: 1px solid #ddd;
        padding: .75rem 1rem;
        border-radius: 6px;
        max-width: 500px;
    }

    .connect-notice.connected {
        background-color: #e6ffed;
        border-color: #b7eb8f;
        color: green;
    }

    .connect-notice.not-connected {
        background-color: #fff1f0;
        border-color: #ffa39e;
        color: red;
    }
</style>
@endsection