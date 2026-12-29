@extends('admin::layouts.admin_layout')
@section('title', __('options::options.Tùy chọn SMTP'))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('options::options.Tùy chọn SMTP') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url('options', 'smtp') }}" method="post" accept-charset="utf-8">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="smtp_host">{{ __('options::options.Máy chủ gửi thư') }}</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="smtp_host" value="{{ $smtp->smtp_host ?? 'smtp.gmail.com' }}" id="smtp_host">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="protocol">{{ __('options::options.Phương thức gửi thư') }}</label>
                    </th>
                    <td>
                        <select class="bm-form-control" id="protocol" name="protocol">
                            <option value="smtp" {{ $smtp->protocol ?? '' === 'smtp' ? 'selected' : '' }}>SMTP</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="encryption">{{ __('options::options.Phương thức mã hóa') }}</label>
                    </th>
                    <td>
                        <select class="bm-form-control" id="encryption" name="encryption">
                            <option value="ssl" {{ $smtp->encryption ?? '' === 'ssl' ? 'selected' : '' }}>SSL</option>
                            <option value="tls" {{ $smtp->encryption ?? '' === 'tls' ? 'selected' : '' }}>TLS</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="smtp_port">{{ __('options::options.Cổng') }}</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="smtp_port" value="{{ $smtp->smtp_port ?? '587' }}" id="smtp_port">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="smtp_user">{{ __('options::options.Tên người dùng') }}</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="smtp_user" value="{{ $smtp->smtp_user ?? '' }}" id="smtp_user">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="smtp_pass">{{ __('options::options.Mật khẩu ứng dụng') }}</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="password" name="smtp_pass" value="" id="smtp_pass" autocomplete="new-password" placeholder="{{ !empty($smtp->smtp_pass) ? 'Đã lưu. Để trống nếu không đổi' : '' }}">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="smtp_name">{{ __('options::options.Gửi từ') }}</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="smtp_name" value="{{ $smtp->smtp_name ?? get_option('blogname') }}" id="smtp_name">
                    </td>
                </tr>
                <tr>
                    <th scope="row">{{ __('options::options.Test gửi mail') }}</th>
                    <td>
                        <label class="switch">
                            <input id="testmail" type="checkbox" name="testmail" value="1">
                            <span class="slider round"></span>
                        </label>
                    </td>
                </tr>
                <tr class="testmail hide">
                    <th scope="row">
                        <label for="smtp_test_to">{{ __('options::options.Gửi đến') }}</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="smtp_test_to" value="{{ $user->user_email ?? '' }}" id="smtp_test_to">
                    </td>
                </tr>
                <tr class="testmail hide">
                    <th scope="row">
                        <label for="smtp_test_mess">{{ __('options::options.Nội dung') }}</label>
                    </th>
                    <td>
                        <textarea class="bm-form-control regular-text" name="smtp_test_mess" cols="40" rows="5" id="smtp_test_mess" style="height: 50px; overflow: hidden;">{{ $smtp->test_mess ?? 'Đây là email thử nghiệm từ hệ thống ...' }}</textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <input class="bm-btn-submit" type="submit" name="submitted" value="{{ __('options::options.Lưu thay đổi') }}">
                    </th>
                </tr>
            </tbody>
        </table>
    </form>
</div>
@endsection