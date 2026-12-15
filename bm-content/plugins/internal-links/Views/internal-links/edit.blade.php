@extends('admin::layouts.admin_layout')
@section('title', __(PAGENOW.'::messages.edit_item'))
@section('content')
<div class="bm-admin-title">
    <h1>{{ __(PAGENOW.'::messages.edit_item') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'edit', $data->id) }}" method="post">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="title">Tiêu đề</label>
                </th>
                <td>
                    <input id="title" class="bm-form-control large-text" type="text" name="title" value="{{ $data->title }}" autofocus required>
                    <p class="bm-description">Tiêu đề cho cấu trúc nội bộ của bạn. Yêu cầu.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="url">URL</label>
                </th>
                <td>
                    <input id="url" class="bm-form-control large-text" type="url" name="url" value="{{ $data->url }}" required>
                    <p class="bm-description">Bạn muốn liên kết đến trang nào? Yêu cầu.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="keywords">Các từ khóa</label>
                </th>
                <td>
                    <textarea id="keywords" class="bm-form-control large-text" name="keywords" rows="3">{{ $data->keywords }}</textarea>
                    <p class="bm-description">Những điều khoản nào nên được thay thế? Sử dụng enter hoặc tab để kết thúc một thuật ngữ. Yêu cầu.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="case_sensitive">Trường hợp nhạy cảm</label>
                </th>
                <td>
                    <label class="td-label" style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <input class="bm-form-control" type="checkbox" name="case_sensitive" value="1" id="case_sensitive" {{ $data->case_sensitive ? 'checked' : '' }}>
                        <span>Từ khóa có nên phân biệt chữ hoa chữ thường không?</span>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="link_title">Tiêu đề liên kết</label>
                </th>
                <td>
                    <input id="link_title" class="bm-form-control large-text" type="text" name="link_title" value="{{ $data->link_title }}">
                    <p class="bm-description">Tiêu đề nào nên được đặt cho tiêu đề Thuộc tính HTML? Nếu không có tiêu đề nào được đặt, tiêu đề nội bộ sẽ được đặt.</p>
                    <br>
                    <label class="td-label" style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <input class="bm-form-control" type="checkbox" name="notitle" value="1" id="notitle" {{ $data->notitle ? 'checked' : '' }}>
                        <span>Không sử dụng tiêu đề liên kết (không được khuyến nghị)</span>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="follow">Liên kết theo dõi</label>
                </th>
                <td>
                    <label class="td-label" style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <input class="bm-form-control" type="checkbox" name="follow" value="1" id="follow" {{ $data->follow ? 'checked' : '' }}>
                        <span>Những người tìm kiếm có nên theo liên kết này không? Nếu không, rel = "nofollow" sẽ được đặt.</span>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="target-self">Liên kết mục tiêu</label>
                </th>
                <td>
                    <label class="td-label" style="display: flex; gap: 6px; flex-wrap: wrap; margin: 0 0 8px;">
                        <input class="bm-form-control" type="radio" name="target" value="_self" id="target-self" {{ $data->target == '_self' ? 'checked' : '' }}>
                        <span>Mở trong cùng một tab</span>
                    </label>
                    <label class="td-label" style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <input class="bm-form-control" type="radio" name="target" value="_blank" id="target-blank" {{ $data->target == '_blank' ? 'checked' : '' }}>
                        <span>Cửa sổ mới ( target="_blank" )</span>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="partly_match">Thay thế một phần</label>
                </th>
                <td>
                    <label class="td-label" style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <input class="bm-form-control" type="checkbox" name="partly_match" value="1" id="partly_match" {{ $data->partly_match ? 'checked' : '' }}>
                        <span>Cho phép thay thế một phần các từ. (ví dụ: success trong successful)</span>
                    </label>
                </td>
            </tr>
        </table>
        <br>
        <input type="submit" class="bm-btn-submit" name="dosubmit" value="Cập nhật">
    </form>
</div>
@endsection

@push('styles')
<style>
    label {
        font-weight: 500;
    }
    span {
        font-weight: 400;
    }
    .bm-form-control {
        font-family: inherit;
    }
</style>
@endpush