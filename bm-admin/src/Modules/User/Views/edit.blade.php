@extends('admin::layouts.admin_layout')
@section('title', 'Thành viên')
@section('content')
    <div class="bm-admin-title"> 
        <h1>{{ __('user::user.Chỉnh sửa người dùng') }} {{ old('display_name', $user->display_name) }}</h1>
    </div>
    <div class="bm-admin-content">
        <form id="your-profile" action="{{ admin_url('user', 'update', $user->id) }}" enctype="multipart/form-data" method="post" accept-charset="utf-8">
            @csrf
            @method('PUT')
            <input type="hidden" name="pagenow" value="profile">
            <input type="hidden" name="typenow" value="profile">
            <input type="hidden" name="_ws_http_referer" value="?mod=profile">
            <table class="bm-form-table">
                <tbody>
                    <tr>
                        <th>
                            <h4>{{ __('profile::profile.Thông tin tài khoản') }}</h4>
                        </th>
                    </tr>
                    <tr>
                        <th>
                            <label for="user_login">{{ __('profile::profile.Tên người dùng') }}</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" type="text" value="{{ $user->user_login }}" readonly id="user_login">
                            <p class="bm-description">{{ __('profile::profile.Tài khoản không thể thay đổi.') }}</p>
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="display_name">{{ __('profile::profile.Tên hiển thị') }}</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" type="text" name="display_name" value="{{ old('display_name', $user->display_name) }}" required="1" minlength="2" id="display_name">
                            @error('display_name')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="user_email">Email</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" type="email" name="user_email" value="{{ old('user_email', $user->user_email) }}" required="1" id="user_email">
                            @error('user_email')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                            <p class="bm-description">{!! __('profile::profile.Nếu bạn thay đổi, chúng tôi sẽ gửi một email xác nhận đến địa chỉ email mới. <b>Địa chỉ mới sẽ không được kích hoạt cho đến khi bạn xác nhận.</b>') !!}</p>
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="phone">{{ __('profile::profile.Số điện thoại') }}</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}">
                            @error('phone')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="admin_bar_front">{{ __('profile::profile.Thanh công cụ') }}</label>
                        </th>
                        <td>
                            <div class="td-label">
                                @php
                                    $adminBarFront = get_user_meta($user->id, 'admin_bar_front', true);
                                @endphp
                                <input type="checkbox" name="admin_bar_front" value="1" id="admin_bar_front" @checked($adminBarFront == '1')>
                                <label for="admin_bar_front">{{ __('profile::profile.Hiển thị thanh quản trị khi xem trang') }}</label>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="avatar">{{ __('profile::profile.Ảnh đại diện') }}</label>
                        </th>
                        <td>
                            {{ form_field_upload('avatar', $user->avatar ?? '', $folderUpload); }}
                        </td>
                    </tr>
                    @php
                        // Chuẩn bị sẵn dữ liệu ô Tiểu sử mặc định của hệ thống core
                        $default_fields = [
                            [
                                'id'    => 'description',
                                'name'  => 'description[description]',
                                'label' => __('profile::profile.Tiểu sử'),
                                'value' => old('description.description', get_user_meta($user['id'], 'description', true))
                            ]
                        ];

                        // Tạo Hook để plugin Polylang (nếu có bật) can thiệp và ghi đè / nhân bản các ô nhập liệu theo ngôn ngữ
                        $profile_description_fields = apply_filters('bm_profile_description_fields', $default_fields, $user['id']);
                    @endphp

                    @foreach($profile_description_fields as $field)
                        <tr>
                            <th>
                                <label for="{{ $field['id'] }}">{!! $field['label'] !!}</label>
                            </th>
                            <td>
                                <textarea 
                                    class="bm-form-control regular-text editor-short1" 
                                    name="{{ $field['name'] }}" 
                                    cols="40" 
                                    rows="5" 
                                    id="{{ $field['id'] }}"
                                >{{ $field['value'] }}</textarea>
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <th>
                            <h4>{{ __('profile::profile.Tùy chọn cá nhân') }}</h4>
                        </th>
                    </tr>
                    <tr>
                        <th>
                            <label for="send_user_notification">{{ __('profile::profile.Giao diện quản trị') }}</label>
                        </th>
                        <td>
                            @include('admin::components.color-scheme-picker', ['current' => admin_color_scheme($user->id)])
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <div style="display: flex; gap: 6px; align-items: center;">
                                <label for="locale">{{ __('profile::profile.Ngôn ngữ') }}</label>
                                <i class="fa fa-language"></i>
                            </div>
                        </th>
                        <td>
                            <select name="locale" id="locale" class="bm-form-control">
                                @php
                                    $userLocale = $user->meta->locale ?? 'site-default';
                                @endphp
                                <option value="site-default" {{ $userLocale == 'site-default' ? 'selected' : '' }}>{{ __('profile::profile.Trang web mặc định') }}</option>
                                <option value="vi" {{ $userLocale == 'vi' ? 'selected' : '' }}>Tiếng Việt</option>
                                <option value="en" {{ $userLocale == 'en' ? 'selected' : '' }}>English</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <h4>{{ __('profile::profile.Quản lý tài khoản') }}</h4>
                        </th>
                    </tr>
                    <tr>
                        <th>
                            <label for="generate-pw">{{ __('profile::profile.Mật khẩu mới') }}</label>
                        </th>
                        <td>
                            <div id="user-pass-wrap">
                                <div class="form-input">
                                    <button type="button" class="bm-btn" id="generate-pw">{{ __('profile::profile.Đặt lại mật khẩu') }}</button>
                                    <div id="generated-password-field"></div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="destroy_sessions">{{ __('profile::profile.Phiên đăng nhập') }}</label>
                        </th>
                        <td>
                            <select name="role_key" id="role" class="bm-form-control">
                                <option value="">-- {{ __('user::user.Chọn vai trò') }} --</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->role_key }}"
                                        {{ old('role_key', $user->role_key ?? '') == $role->role_key ? 'selected' : '' }}>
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
            <input class="bm-btn-submit" type="submit" name="form-submitted" value="{{ __('profile::profile.Cập nhật hồ sơ') }}">
        </form>
    </div>
@endsection