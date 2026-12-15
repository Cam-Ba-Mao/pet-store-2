@extends('admin::layouts.admin_layout')
@section('title', __('profile::profile.Hồ sơ'))
@section('content')
    <script src="{{ bm_admin_directory_uri('html/dist/js/zxcvbn.min.js') }}"></script>
    <div class="bm-admin-title"> 
        <h1>{{ __('profile::profile.Hồ sơ') }}</h1>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form id="your-profile" action="{{ admin_url('profile', 'update') }}" enctype="multipart/form-data" method="post" accept-charset="utf-8">
            @csrf
            @method('PUT')           
            <table class="bm-form-table">
                <tbody>
                    <tr class="user_info" id="field-user_info">
                        <th>
                            <h4>{{ __('profile::profile.Thông tin tài khoản') }}</h4>
                        </th>
                    </tr>
                    <tr class="user_login" id="field-user_login">
                        <th>
                            <label for="user_login">{{ __('profile::profile.Tên người dùng') }}</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" type="text" value="{{ $user['user_login'] }}" readonly id="user_login">
                            <p class="bm-description">{{ __('profile::profile.Tài khoản không thể thay đổi.') }}</p>
                        </td>
                    </tr>
                    <tr class="display_name" id="field-display_name">
                        <th>
                            <label for="display_name">{{ __('profile::profile.Tên hiển thị') }}</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" type="text" name="display_name" value="{{ old('display_name', $user['display_name']) }}" required="1" minlength="2" id="display_name">
                            @error('display_name')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                    <tr class="user_email" id="field-user_email">
                        <th>
                            <label for="user_email">Email</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" type="email" name="user_email" value="{{ old('user_email', $user['user_email']) }}" required="1" id="user_email">
                            @error('user_email')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                            <p class="bm-description">{!! __('profile::profile.Nếu bạn thay đổi, chúng tôi sẽ gửi một email xác nhận đến địa chỉ email mới. <b>Địa chỉ mới sẽ không được kích hoạt cho đến khi bạn xác nhận.</b>') !!}</p>
                            @php
                                $pendingEmail = get_user_meta($user['id'], 'pending_email');
                            @endphp
                            @if ($pendingEmail && $pendingEmail !== $user['user_email'])
                                <div class="bm-admin-notice notice-success" style="margin: 6px 0 0; padding: 8px 12px;">
                                    <div class="bm-admin-notice__content">
                                        Email mới (<code>{{ $pendingEmail }}</code>) đang chờ xác nhận.
                                        <a href="{{ admin_url(TAXONOMY, 'cancelPendingEmail') }}">{{ __('profile::profile.Hủy') }}</a>
                                    </div>
                                </div>
                            @endif
                        </td>
                    </tr>
                    <tr class="phone" id="field-phone">
                        <th>
                            <label for="phone">{{ __('profile::profile.Số điện thoại') }}</label>
                        </th>
                        <td>
                            <input class="bm-form-control regular-text" id="phone" type="text" name="phone" value="{{ old('phone', $user['phone']) }}">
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
                                    $adminBarFront = get_user_meta($user['id'], 'admin_bar_front', true);
                                @endphp
                                <input type="checkbox" name="admin_bar_front" value="1" id="admin_bar_front" @checked($adminBarFront == '1')>
                                <label for="admin_bar_front">{{ __('profile::profile.Hiển thị thanh quản trị khi xem trang') }}</label>
                            </div>
                        </td>
                    </tr>
                    <tr class="avatar" id="field-avatar">
                        <th>
                            <label for="avatar">{{ __('profile::profile.Ảnh đại diện') }}</label>
                        </th>
                        <td>
                            {{ form_field_upload('avatar', $user['avatar'] ?? ''); }}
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
                            @php 
                                // Hàm nguyên bản của WP để lấy metadata của user
                                $current_color = get_user_meta(session('user_id'), 'admin_color', true);

                                // Đặt giá trị mặc định nếu database trống hoặc chưa có dữ liệu
                                if (empty($current_color)) {
                                    $current_color = 'default';
                                }
                            @endphp
                            <div class="color-scheme-picker">                                
                                <!-- Lựa chọn Mặc định -->
                                <label class="scheme-option">
                                    <input type="radio" name="admin_color" value="default" @checked($current_color === 'default')>
                                    <span>{{ __('profile::profile.Mặc định') }}</span>
                                    <div class="preview-palette">
                                    <span style="background: #1e1e1e"></span>
                                    <span style="background: #3858e9"></span>
                                    <span style="background: #7b90ff"></span>
                                    </div>
                                </label>

                                <!-- Lựa chọn Đại dương -->
                                <label class="scheme-option">
                                    <input type="radio" name="admin_color" value="fresh" @checked($current_color === 'fresh')>
                                    <span>Fresh</span>
                                    <div class="preview-palette">
                                    <span style="background: #1d2327"></span>
                                    <span style="background: #2c3338"></span>
                                    <span style="background: #2271b1"></span>
                                    <span style="background: #72aee6"></span>
                                    </div>
                                </label>

                                <!-- Lựa chọn Hoàng hôn -->
                                {{-- <label class="scheme-option">
                                    <input type="radio" name="admin_theme" value="sunrise">
                                    <span>Hoàng hôn</span>
                                    <div class="preview-palette">
                                    <span style="background: #382c2c"></span>
                                    <span style="background: #dd3333"></span>
                                    </div>
                                </label> --}}
                            </div>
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
                                    $userLocale = $user['meta']['locale'] ?? 'site-default';
                                @endphp
                                <option value="site-default" {{ $userLocale == 'site-default' ? 'selected' : '' }}>{{ __('profile::profile.Trang web mặc định') }}</option>
                                <option value="vi" {{ $userLocale == 'vi' ? 'selected' : '' }}>Tiếng Việt</option>
                                <option value="en" {{ $userLocale == 'en' ? 'selected' : '' }}>English</option>
                            </select>
                        </td>
                    </tr>
                    <tr class="user_manage" id="field-user_manage">
                        <th>
                            <h4>{{ __('profile::profile.Quản lý tài khoản') }}</h4>
                        </th>
                    </tr>
                    <tr class="user_pass" id="field-user_pass">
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
                    <tr class="destroy_sessions" id="field-destroy_sessions">
                        <th>
                            <label for="destroy_sessions">{{ __('profile::profile.Phiên đăng nhập') }}</label>
                        </th>
                        <td>
                            <ul id="session-list">
                                @php
                                    $sessions = json_decode(get_user_meta($user['id'], 'session_ids'), true);
                                    $currentSessionId = session('session_id');
                                @endphp

                                @foreach ($sessions as $session)
                                    <li>
                                        <div>
                                            <strong>{{ $session['ip'] }}</strong> – {{ $session['user_agent'] }} <br>
                                            <small>{{ \Carbon\Carbon::parse($session['created_at'])->format('d/m/Y H:i:s') }}</small>
                                        </div>
                                        <div class="session-list__button">
                                            @if ($session['id'] === $currentSessionId)
                                                <span style="color: green;">({{ __('profile::profile.Phiên hiện tại') }})</span>
                                            @else
                                                <button class="btn-destroy-session" data-session-id="{{ $session['id'] }}">{{ __('profile::profile.Hủy phiên') }}</button>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>

                            @if (count($sessions) > 1)
                                <button class="bm-btn" type="button" id="destroy-all-other-sessions">{{ __('profile::profile.Đăng xuất khỏi những nơi khác (trừ phiên hiện tại)') }}</button>
                            @endif
                            {{-- <button class="bm-btn" type="button" id="destroy_sessions">Đăng xuất khỏi những nơi khác</button> --}}
                            <p class="bm-description">{{ __('profile::profile.Bạn chỉ có thể đăng nhập ở khu vực này.') }}</p>
                        </td>
                    </tr>
                    {!! do_action('bm_admin_profile_row_field') !!}
                </tbody>
            </table><br>
            <input class="bm-btn-submit" type="submit" name="form-submitted" value="{{ __('profile::profile.Cập nhật hồ sơ') }}">
        </form>
    </div>
@endsection
<style>
    #session-list {
        list-style: none;
        padding: 0;
        margin: 0 0 10px 0;
        max-width: 600px;
    }

    #session-list li {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        padding: 12px 16px;
        margin-bottom: 10px;
        position: relative;
        font-size: 14px;
        display: flex;
        justify-content: space-between;
        gap: 1rem;
    }

    #session-list li strong {
        color: #343a40;
    }

    #session-list li small {
        color: #6c757d;
        font-size: 12px;
        margin-top: 6px;
        display: block;
    }

    #session-list li span {
        font-weight: bold;
        color: green;
    }

    .session-list__button {
        flex-shrink: 0
    }

    .btn-destroy-session {
        /* position: absolute;
        right: 16px;
        top: 50%; */
        /* transform: translateY(-50%); */
        background-color: #dc3545;
        color: #fff;
        border: none;
        padding: 6px 10px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 13px;
    }

    .btn-destroy-session:hover {
        background-color: #c82333;
    }

    #destroy-all-other-sessions {
        background-color: #007bff;
        color: #fff;
        border: none;
        padding: 8px 14px;
        border-radius: 6px;
        font-size: 14px;
        cursor: pointer;
    }

    #destroy-all-other-sessions:hover {
        background-color: #0069d9;
    }

    .description {
        margin-top: 10px;
        color: #6c757d;
        font-style: italic;
    }

    @media screen and (max-width: 575px){
        #session-list li {
            flex-direction: column
        }
    }

    .text-success {
        font-weight: bold;
        color: green;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.btn-destroy-session').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!confirm('Bạn có chắc muốn hủy phiên này không?')) return;
            const sessionId = this.dataset.sessionId;

            fetch("{{ admin_url(TAXONOMY, 'destroySingleSession') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ session_id: sessionId })
            })
            .then(res => res.json())
            .then(data => location.reload());
        });
    });

    document.getElementById('destroy-all-other-sessions')?.addEventListener('click', function () {
        if (!confirm('Bạn có chắc muốn hủy tất cả phiên khác không?')) return;

        fetch("{{ admin_url(TAXONOMY, 'destroyOtherSessions') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            },
        })
        .then(res => res.json())
        .then(data => location.reload());
    });
});
</script>