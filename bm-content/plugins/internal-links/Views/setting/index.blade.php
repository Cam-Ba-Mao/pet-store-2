@extends('admin::layouts.admin_layout')
@section('title', __(PAGENOW.'::messages.setting'))
@section('content')
<div class="bm-admin-title">
    <h1>{{ __(PAGENOW.'::messages.setting') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'setting') }}" method="post">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="post_max_links">Liên kết tối đa</label>
                </th>
                <td>
                    <input id="post_max_links" class="bm-form-control small-text" type="text" name="post_max_links" value="{{ $data->post_max_links ?? 1 }}">
                    <p class="bm-description">Số lượng liên kết nội bộ tối đa được phép đặt trong 1 URL. Nhập 0 để không giới hạn.</p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="whitelist">Danh sách trắng</label>
                </th>
                <td>
                    <textarea id="whitelist" class="bm-form-control large-text" rows="3" name="whitelist">{{ $data->whitelist ?? '' }}</textarea>
                    <p class="bm-description">Chỉ những trang này nên được thay đổi. Một url trên mỗi dòng. Không bắt buộc.</p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="blacklist">Danh sách đen</label>
                </th>
                <td>
                    <textarea id="blacklist" class="bm-form-control large-text" rows="3" name="blacklist">{{ $data->blacklist ?? '' }}</textarea>
                    <p class="bm-description">Cung cấp các trang không nên thay đổi. Một url trên mỗi dòng. Không bắt buộc.</p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="posttypes">Các loại bài đăng</label>
                </th>
                <td>
                    <textarea id="posttypes" class="bm-form-control large-text" rows="3" name="posttypes">{{ $data->posttypes ?? '' }}</textarea>
                    <p class="bm-description">Cung cấp các loại bài đăng mà các liên kết nên được đặt. Một loại bài đăng trên mỗi dòng: post (bài viết), page (trang). Không bắt buộc.</p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="exclude_tags">Các phần tử HTML bị loại trừ</label>
                </th>
                <td>
                    <textarea id="exclude_tags" class="bm-form-control large-text" rows="3" name="exclude_tags">{{ $data->exclude_tags ?? '' }}</textarea>
                    <p class="bm-description">Cung cấp các bộ chọn html mà không có liên kết nào nên được đặt. Một bộ chọn trên mỗi dòng, ví dụ: blockquote, .ten-class, #ten-id. Tiêu đề h1–h6, nút và link có sẵn luôn được bỏ qua. Không bắt buộc.</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="exclude_links">Liên kết thủ công</label>
                </th>
                <td>
                    <label class="td-label" style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <input class="bm-form-control" type="checkbox" name="exclude_links" value="1" id="exclude_links" {{ !empty($data->exclude_links) ? 'checked' : '' }}>
                        <span>Loại trừ các Internal Links đã được gắn thủ công trên 1 trang.</span>
                    </label>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="bold_links">In đậm từ khóa</label>
                </th>
                <td>
                    <label class="td-label" style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <input class="bm-form-control" type="checkbox" name="bold_links" value="1" id="bold_links" {{ !empty($data->bold_links) ? 'checked' : '' }}>
                        <span>Bật chức năng này nếu muốn in đậm (bold) liên kết nội bộ.</span>
                    </label>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="disable_admin_tracking">Tắt theo dõi khi đăng nhập</label>
                </th>
                <td>
                    <label class="td-label" style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <input class="bm-form-control" type="checkbox" name="disable_admin_tracking" value="1" id="disable_admin_tracking" {{ !empty($data->disable_admin_tracking) ? 'checked' : '' }}>
                        <span>Không theo dõi các lần nhấp vào liên kết khi đăng nhập.</span>
                    </label>
                </td>
            </tr>
        </table>
        <br>
        <input type="submit" class="bm-btn-submit" name="dosubmit" value="Lưu thay đổi">
    </form>
</div>
@endsection

@push('styles')
<style>
    .bm-form-control {
        font-family: inherit;
    }
</style>
@endpush