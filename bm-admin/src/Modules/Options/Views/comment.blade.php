@extends('admin::layouts.admin_layout')
@section('title', __('options::options.Cài đặt Bình luận'))
@section('content')
<div class="bm-admin-title">
    <h1>{{ __('options::options.Cài đặt Bình luận') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url('options', 'comment') }}" method="POST">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="comment_enabled">{{ __('options::options.Bật tắt Bình luận') }}</label>
                    </th>
                    <td>
                        <label class="switch">
                            <input id="comment_enabled" type="checkbox" name="comment_enabled" value="1" @checked(get_option('comment_enabled') == 1)>
                            <span class="slider round"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="comment_per_page">{{ __('options::options.Số bình luận / 1 trang') }}</label>
                    </th>
                    <td>
                        <input type="number" name="comment_per_page" value="{{ get_option('comment_per_page') ?? '' }}" id="comment_per_page" class="bm-form-control small-text" min="5" required="1">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="avatar_width">{{ __('options::options.Chiều rộng ảnh đại diện') }}</label>
                    </th>
                    <td>
                        <input type="number" name="avatar_width" value="{{ get_option('avatar_width') ?? '' }}" id="avatar_width" class="bm-form-control small-text" min="25" required="1">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="avatar_height">{{ __('options::options.Chiều cao ảnh đại diện') }}</label>
                    </th>
                    <td>
                        <input type="number" name="avatar_height" value="{{ get_option('avatar_height') ?? '' }}" id="avatar_height" class="bm-form-control small-text" min="25" required="1">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="avatar_type">{{ __('options::options.Loại ảnh đại diện') }}</label>
                    </th>
                    <td>
                        <select name="avatar_type" id="avatar_type" class="bm-form-control">
                            <option value="0" @selected(get_option('avatar_type') == 0)>{{ __('options::options.2 ký tự cuối của tên') }}</option>
                            <option value="1" @selected(get_option('avatar_type') == 1)>{{ __('options::options.Ký tự đầu + cuối của tên') }}</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="comment_send_email">{{ __('options::options.Gửi mail') }}</label>
                    </th>
                    <td>
                        <select name="comment_send_email" id="comment_send_email" class="bm-form-control">
                            <option value="0" @selected(get_option('comment_send_email') == 0)>{{ __('options::options.Không') }}</option>
                            <option value="1" @selected(get_option('comment_send_email') == 1)>{{ __('options::options.Có') }}</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="avatar_qtv">{{ __('options::options.Ảnh đại diện QTV') }}</label>
                    </th>
                    <td>
                        {{ form_field_upload('avatar_qtv', get_option('avatar_qtv') ?? ''); }}
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="comment_limit">{{ __('options::options.Giới hạn thảo luận') }}</label>
                    </th>
                    <td>
                        <input type="number" name="comment_limit" value="{{ get_option('comment_limit') ?? '' }}" id="comment_limit" class="bm-form-control small-text">
                        <p class="bm-description">{{ __('options::options.Giới hạn số bình luận chưa được xét duyệt của 1 client ip. (0 = Unlimited)') }}</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="blacklist_ips">IPs blacklist</label>
                    </th>
                    <td>
                        <textarea name="blacklist_ips" cols="40" rows="4" id="blacklist_ips" value="" class="bm-form-control large-text" style="height: 92px; overflow: hidden;"></textarea>
                        <p class="bm-description">{{ __('options::options.Phân cách nhau bởi dấu phẩy (,).') }}</p>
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