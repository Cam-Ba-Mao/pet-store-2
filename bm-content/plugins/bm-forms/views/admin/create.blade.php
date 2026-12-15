@extends('admin::layouts.admin_layout')
@section('title', 'Thêm mới Form')
@section('content')
<div class="bm-admin-title"><h1>Thêm mới Form</h1></div>
<div class="bm-admin-content">
    <form action="{{ admin_url(TAXONOMY, 'store') }}" method="POST">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="title">Tiêu đề</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="title" value="" required>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="notification_emails">Danh sách Email thông báo</label>
                </th>
                <td>
                    <textarea 
                        id="notification_emails" 
                        class="bm-form-control regular-text" 
                        name="notification_emails" 
                        rows="3" 
                        placeholder="admin1@gmail.com, admin2@gmail.com"
                    >{{ old('notification_emails') }}</textarea>
                    <p class="description" style="font-size: 12px; color: #666; margin-top: 5px;">
                        Nhập các email nhận thông báo khi có lượt gửi form mới. Phân cách nhiều email bằng dấu phẩy <code>,</code> hoặc xuống dòng.
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="fields">Fields</label>
                </th>
                <td>
                    @include('bm-forms::admin.component.fields-editor')
                </td>
            </tr>

        </table>
        <button type="submit" class="bm-btn-submit">Thêm mới</button>
    </form>
</div>
@endsection