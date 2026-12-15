@extends('admin::layouts.admin_layout')
@section('title', 'Cài đặt Form')
@section('content')
    <div class="bm-admin-title">
        <h1>Cài đặt Form</h1>
    </div>
    <div class="bm-admin-content">
        <div class="bm-forms-setting">
            {!! bm_admin_notice() !!}
            <div class="bm-forms-setting__tab" data-tabs> 
                <div class="bm-tabs-wrapper">
                    <ul class="bm-tabs">
                        <li class="bm-tab active" data-tab-target="#google-oauth">Google OAuth 2.0</li>
                        <li class="bm-tab" data-tab-target="#google-recaptcha">Google reCAPTCHA</li>
                    </ul>
                </div>
                <div class="bm-tab-content">
                    <div class="show fade-in" id="google-oauth" data-tab-content>
                        <p class="bm-description">Vô link <a href="https://console.cloud.google.com/" target="_blank">https://console.cloud.google.com/</a> để cấu hình.</p>
                        <form action="{{ admin_url(TAXONOMY. '/settings') }}" method="post" accept-charset="utf-8">
                            @csrf
                            <input type="hidden" name="tab_provider" value="google_oauth">
                            <table class="bm-form-table">
                                <tbody>
                                    <tr>
                                        <th scope="row">
                                            <label for="google_client_id">Client ID</label>
                                        </th>
                                        <td>
                                            <input type="text" id="google_client_id" name="bm_forms_google_client_id" class="bm-form-control regular-text" value="{{ get_option('bm_forms_google_client_id') ?? '' }}">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="google_client_secret">Client Secret</label>
                                        </th>
                                        <td>
                                            <input type="text" id="google_client_secret" name="bm_forms_google_client_secret" class="bm-form-control regular-text" value="{{ get_option('bm_forms_google_client_secret') ?? '' }}">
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
                    <div id="google-recaptcha" data-tab-content>
                        <p class="bm-description">Vô link <a href="https://www.google.com/recaptcha/admin/">https://www.google.com/recaptcha/admin/</a> để cấu hình và lấy thông tin site_key, secret_key.</p>
                        <form action="{{ admin_url('bm-forms', 'settings') }}" method="post" accept-charset="utf-8">
                            @csrf
                            <input type="hidden" name="tab_provider" value="google_recaptcha">
                            <table class="bm-form-table">
                                <tbody>
                                    <tr>
                                        <th scope="row">
                                            <label for="bm_forms_g_recaptcha_enable">Bật tắt Recaptcha</label>
                                        </th>
                                        <td>
                                            <label class="switch">
                                                <input type="checkbox" id="bm_forms_g_recaptcha_enable" name="bm_forms_g_recaptcha_enable" value="1" {{ get_option('bm_forms_g_recaptcha_enable') == 1 ? 'checked' : '' }}>
                                                <span class="slider round"></span>
                                            </label>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="bm_forms_g_recaptcha_ver">Phiên bản</label>             
                                        </th>
                                        <td>
                                            <select id="bm_forms_g_recaptcha_ver" name="bm_forms_g_recaptcha_ver" class="form-control">
                                                <option value="v2" {{ get_option('bm_forms_g_recaptcha_ver') == 'v2' ? 'selected' : '' }}>reCAPTCHA v2</option>
                                                <option value="v3" {{ get_option('bm_forms_g_recaptcha_ver') == 'v3' ? 'selected' : '' }}>reCAPTCHA v3</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="site_key_v2">Site Key</label>
                                        </th>
                                        <td>
                                            <input type="text" id="site_key_v2" name="bm_forms_g_recaptcha_site_key_v2" class="bm-form-control regular-text" value="{{ get_option('bm_forms_g_recaptcha_site_key_v2') ?? '' }}">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="secret_key_v2">Secret Key</label>
                                        </th>
                                        <td>
                                            <input type="text" id="secret_key_v2" name="bm_forms_g_recaptcha_secret_key_v2" class="bm-form-control regular-text" value="{{ get_option('bm_forms_g_recaptcha_secret_key_v2') ?? '' }}">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="site_key_v3">Site Key</label>
                                        </th>
                                        <td>
                                            <input type="text" id="site_key_v3" name="bm_forms_g_recaptcha_site_key_v3" class="bm-form-control regular-text" value="{{ get_option('bm_forms_g_recaptcha_site_key_v3') ?? '' }}">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="secret_key_v3">Secret Key</label>
                                        </th>
                                        <td>
                                            <input type="text" id="secret_key_v3" name="bm_forms_g_recaptcha_secret_key_v3" class="bm-form-control regular-text" value="{{ get_option('bm_forms_g_recaptcha_secret_key_v3') ?? '' }}">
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
<script>
    document.addEventListener('DOMContentLoaded', function() {

        const recaptchaVerSelect = document.getElementById('bm_forms_g_recaptcha_ver');
        const siteKeyV2Row = document.getElementById('site_key_v2')?.closest('tr');
        const secretKeyV2Row = document.getElementById('secret_key_v2')?.closest('tr');
        const siteKeyV3Row = document.getElementById('site_key_v3')?.closest('tr');
        const secretKeyV3Row = document.getElementById('secret_key_v3')?.closest('tr');

        function toggleRecaptchaFields() {
            if (!recaptchaVerSelect) return;
            
            const ver = recaptchaVerSelect.value;

            if (ver === 'v2') {
                // Hiện v2, ẩn v3
                if (siteKeyV2Row) siteKeyV2Row.style.display = '';
                if (secretKeyV2Row) secretKeyV2Row.style.display = '';
                if (siteKeyV3Row) siteKeyV3Row.style.display = 'none';
                if (secretKeyV3Row) secretKeyV3Row.style.display = 'none';
            } else {
                // Hiện v3, ẩn v2
                if (siteKeyV2Row) siteKeyV2Row.style.display = 'none';
                if (secretKeyV2Row) secretKeyV2Row.style.display = 'none';
                if (siteKeyV3Row) siteKeyV3Row.style.display = '';
                if (secretKeyV3Row) secretKeyV3Row.style.display = '';
            }
        }

        // Chạy lần đầu khi load trang
        toggleRecaptchaFields();

        // Lắng nghe sự kiện thay đổi select v2/v3
        if (recaptchaVerSelect) {
            recaptchaVerSelect.addEventListener('change', toggleRecaptchaFields);
        }

    });
</script>
@endsection