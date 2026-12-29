@extends('admin::layouts.admin_layout')
@section('title', 'BM Social Login')
@section('content')
    <div class="bm-admin-title">
        <h1>BM Social Login</h1>
    </div>
    <div class="bm-admin-content">
        <div class="bm-social-login">
            {!! bm_admin_notice() !!}
            <div class="bm-social-login__tab" data-tabs> 
                <div class="bm-tabs-wrapper">
                    <ul class="bm-tabs">
                        <li class="bm-tab active" data-tab-target="#google-login">Google login</li>
                        <li class="bm-tab" data-tab-target="#zalo-login">Zalo login</li>
                    </ul>
                </div>
                <div class="bm-tab-content">
                    <div class="show fade-in" id="google-login" data-tab-content>
                        <p class="bm-description">Vô link <a href="https://console.cloud.google.com/" target="_blank">https://console.cloud.google.com/</a> để cấu hình. <br> Redirect URI: <?= url('/'); ?>/bm-login/auth/google-login <br> Redirect URI của trang khách (khai báo thêm nếu không dùng Popup): <?= url('/'); ?>/bm-login/auth/google-login?from=site <br> Bật ở đây thì trang quản trị và trang đăng nhập của khách đều có nút Google.</p>
                        <form action="{{ admin_url(TAXONOMY. '/bm-social-login') }}" method="post" accept-charset="utf-8">
                            @csrf
                            <input type="hidden" name="tab_provider" value="google">
                            <table class="bm-form-table">
                                <tbody>
                                    <tr>
                                        <th scope="row">
                                            <label for="google_login_enabled">Bật tắt Google Login</label>
                                        </th>
                                        <td>
                                            <label class="switch">
                                                <input type="checkbox" id="google_login_enabled" name="bm_sl_google_login_enabled" value="1" {{ get_option('bm_sl_google_login_enabled') == 1 ? 'checked' : '' }}>
                                                <span class="slider round"></span>
                                            </label>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="google_client_id">Client ID</label>
                                        </th>
                                        <td>
                                            <input type="text" id="google_client_id" name="bm_sl_google_client_id" class="bm-form-control regular-text" value="{{ get_option('bm_sl_google_client_id') ?? '' }}">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="allow_register">Tự động tạo tài khoản mới</label>
                                        </th>
                                        <td>
                                            <label class="switch">
                                                <input type="checkbox" id="allow_register" name="bm_sl_allow_register" value="1" {{ get_option('bm_sl_allow_register') == 1 ? 'checked' : '' }}>
                                                <span class="slider round"></span>
                                            </label>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="change_popup">Chuyển sang chế độ Popup</label>
                                        </th>
                                        <td>
                                            <label class="switch">
                                                <input type="checkbox" id="change_popup" name="bm_sl_change_popup" value="1" {{ get_option('bm_sl_change_popup') == 1 ? 'checked' : '' }}>
                                                <span class="slider round"></span>
                                            </label>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <input type="submit" name="submitted" class="bm-btn-submit" value="Lưu thay đổi">
                                        </th>
                                    </tr>
                                </tbody>
                            </table>
                        </form>    
                    </div>
                    <div id="zalo-login" data-tab-content>
                        <p class="bm-description">Vô link <a href="https://developers.zalo.me/" target="_blank">https://developers.zalo.me/</a> để cấu hình. <br> Redirect URI: <?= url('/'); ?>/bm-login/zalo/callback <br> Bật ở đây thì trang quản trị và trang đăng nhập của khách đều có nút Zalo.</p>
                        <form action="{{ admin_url(TAXONOMY. '/bm-social-login') }}" method="post" accept-charset="utf-8">
                            @csrf
                            <input type="hidden" name="tab_provider" value="zalo">
                            <table class="bm-form-table">
                                <tbody>
                                    <tr>
                                        <th scope="row">
                                            <label for="zalo_login_enabled">Bật tắt Zalo Login</label>
                                        </th>
                                        <td>
                                            <label class="switch">
                                                <input type="checkbox" id="zalo_login_enabled" name="bm_sl_zalo_login_enabled" value="1" {{ get_option('bm_sl_zalo_login_enabled') == 1 ? 'checked' : '' }}>
                                                <span class="slider round"></span>
                                            </label>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="zalo_app_id">App ID</label>
                                        </th>
                                        <td>
                                            <input type="text" id="zalo_app_id" name="bm_sl_zalo_app_id" class="bm-form-control regular-text" value="{{ get_option('bm_sl_zalo_app_id') ?? '' }}">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="zalo-client-secret">Client Secret</label>
                                        </th>
                                        <td>
                                            <input type="text" id="zalo-client-secret" name="bm_sl_zalo_client_secret" class="bm-form-control regular-text" value="{{ get_option('bm_sl_zalo_client_secret') ?? '' }}">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <input type="submit" name="submitted" class="bm-btn-submit" value="Lưu thay đổi">
                                        </th>
                                    </tr>
                                </tbody>
                            </table>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection