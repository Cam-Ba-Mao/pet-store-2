@extends('admin::layouts.admin_layout')
@section('title', 'BM-2FA')
@section('content')
<div class="bm-admin-title">
    <h1>BM-2FA</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'update') }}" method="post" accept-charset="utf-8">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="otp_enabled">Bật tắt xác thực OTP</label>
                    </th>
                    <td>
                        <label class="switch">
                            <input id="otp_enabled" type="checkbox" name="otp_enabled" value="1" {{ get_option('otp_enabled') == 1 ? 'checked' : '' }}>
                            <span class="slider round"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <input class="bm-btn-submit" type="submit" name="submitted" value="Lưu thay đổi">
                    </th>
                </tr>
            </tbody>
        </table>
    </form>
</div>
@endsection