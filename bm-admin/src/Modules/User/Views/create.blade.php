@extends('admin::layouts.admin_layout')
@section('title', __('user::user.Thêm người dùng mới'))
@section('content')
    <div class="bm-admin-title"> 
        <h1>{{ __('user::user.Thêm người dùng mới') }}</h1>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form id="add-new-user" action="{{ admin_url('user', 'store') }}" enctype="multipart/form-data" method="post" accept-charset="utf-8">
            @csrf
            <div>{{ __('user::user.Tạo một người sử dụng mới và thêm vào trang mạng này.') }}</div>
            <table class="bm-form-table">
                <tbody>
                    <tr>
                        <th>
                            <label for="user_login">{{ __('user::user.Tên người dùng') }}</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" type="text" name="user_login" value="{{ old('user_login') }}" required="1" minlength="3" id="user_login">
                            @error('user_login')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="user_email">Email</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" type="email" name="user_email" value="{{ old('user_email') }}" required="1" id="user_email">
                            @error('user_email')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="phone">{{ __('user::user.Điện thoại') }}</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" id="phone" type="text" name="phone" value="{{ old('phone') }}">
                            @error('phone')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="display_name">{{ __('user::user.Tên hiển thị') }}</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" type="text" name="display_name" value="{{ old('display_name') }}" required="1" minlength="2" id="display_name">
                            @error('display_name')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="avatar">{{ __('user::user.Ảnh đại diện') }}</label>
                        </th>
                        <td>
                            {{ form_field_upload('avatar', $user->avatar ?? '', $folderUpload); }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="generate-pw">{{ __('user::user.Mật khẩu') }}</label>
                        </th>
                        <td>
                            <div id="user-pass-wrap">
                                <div class="form-input">
                                    {{-- <input class="bm-form-control regular-text" type="text" name="user_pass" id="user_pass" value=""> --}}
                                    <button type="button" class="bm-btn" id="generate-pw" style="display: block;">{{ __('user::user.Tạo mật khẩu') }}</button>
                                    <div id="generated-password-field"></div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="send_user_notification">{{ __('user::user.Gửi thông báo') }}</label>
                        </th>
                        <td>
                            <div style="display: flex; align-items: center; gap: 7px">
                                <input type="checkbox" name="send_user_notification" value="1" checked="checked" id="send_user_notification">
                                <label for="send_user_notification" style="font-weight: 400; line-height: 1">{{ __('user::user.Gửi cho thành viên mới đăng ký một email chứa thông tin tài khoản của họ.') }}</label>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="role">{{ __('user::user.Vai trò') }}</label>
                        </th>
                        <td>
                            <select name="role_key" id="role" class="bm-form-control">
                                <option value="">-- {{ __('user::user.Chọn vai trò') }} --</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->role_key }}"
                                        {{ old('role_key', $defaultRole ?? '') == $role->role_key ? 'selected' : '' }}>
                                        {{ $role->role_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('role')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                </tbody>
            </table><br>
            <input class="bm-btn-submit" type="submit" name="form-submitted" value="{{ __('user::user.Thêm người dùng mới') }}">
        </form>
    </div>
@endsection