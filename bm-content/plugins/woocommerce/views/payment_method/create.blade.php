@extends('admin::layouts.admin_layout')
@section('title', 'Thêm Phương thức thanh toán')
@section('content')
<div class="bm-admin-title"> 
    <h1>Thêm Phương thức thanh toán</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url(TAXONOMY, 'store') }}">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="sort_order">Thứ tự</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="number" name="sort_order" id="sort_order" value="{{ old('sort_order') }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="code">Code</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="code" id="code" value="{{ old('code') }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="input-name">Tên hiển thị</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="name" id="input-name" value="{{ old('name') }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="description">Mô tả</label>
                    </th>
                    <td>
                        <textarea class="bm-form-control regular-text" name="description" cols="40" rows="4" id="description">{{ old('description') }}</textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="enabled">Bật / Tắt</label>
                    </th>
                    <td>
                        <label class="switch">
                            <input id="enabled" type="checkbox" name="enabled" value="1" {{ old('enabled', '1') ? 'checked' : '' }}>
                            <span class="slider round"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label>Icon</label>
                    </th>
                    <td>
                        {{ form_field_upload('icon', old('icon', ''), $folderUpload); }}
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="settings">Cài đặt</label>
                    </th>
                    <td>
                        <textarea class="bm-form-control regular-text" name="settings" cols="40" rows="4" id="settings">{{ old('settings') }}</textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row"></th>
                    <td>
                        <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">Thêm mới</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </form>
</div>
@endsection
