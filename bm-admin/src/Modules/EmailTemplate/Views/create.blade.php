@extends('admin::layouts.admin_layout')
@section('title', 'Thêm mẫu thư')
@section('content')
<div class="bm-admin-title"> 
    <h1>Thêm mẫu thư</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url(TAXONOMY, 'store') }}" id="add-taxonomy">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="title">Tên</label>
                </th>
                <td>
                    <input class="bm-form-control large-text" type="text" name="title" value="" id="title" autofocus="1" required="1">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="name">Tên định danh</label>
                </th>
                <td>
                    <input class="bm-form-control large-text" type="text" name="name" value="" id="name" autofocus="1" required="1">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="subject">Tiêu đề gửi email</label>
                </th>
                <td>
                    <input class="bm-form-control large-text" type="text" name="subject" value="" id="subject" autofocus="1" required="1">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="body">Mô tả</label>
                </th>
                <td>
                    <textarea class="bm-form-control editor-short" name="body" cols="40" rows="4" id="body"></textarea>
                </td>
            </tr>
            <tr>
                <th class="hide" scope="row"></th>
                <td>
                    <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">Thêm mẫu thư</button>
                </td>
            </tr>
        </table>
    </form>
</div>
@endsection
