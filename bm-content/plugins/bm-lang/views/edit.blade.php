@extends('admin::layouts.admin_layout')
@section('title', 'Cập nhật Ngôn ngữ')
@section('content')
<div class="bm-admin-title">
    <h1>Chỉnh sửa Ngôn ngữ: {{ $lang->name }}</h1>
</div>
<div class="bm-admin-content">
    <form action="{{ admin_url(TAXONOMY, 'update', $lang->id) }}" method="POST">
        @csrf
        <input type="hidden" name="id" value="{{ $lang->id }}">
        
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="name">Tên Ngôn ngữ</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="name" value="{{ $lang->name }}" required>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="code">Mã ngôn ngữ</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="code" value="{{ $lang->code }}" required>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="locale">Vùng miền</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="locale" value="{{ $lang->locale }}" required>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="flag_list">Icon</label>
                </th>
                <td>
                    <select class="bm-form-control flag_list" name="icon" id="flag_list">
                        <option value="" disabled selected>-- Chọn cờ --</option>
                        @foreach(getFlagList() as $language)
                        <option value="{{ $language->icon }}" data-lang-img="{{ plugin_url('bm-lang/assets/images/flags/').$language->icon }}" @selected($language->icon == $lang->icon)>{{ $language->name }}</option>
                        @endforeach
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="status">Trạng thái</label>
                </th>
                <td>
                    <label class="switch">
                        <input id="status" type="checkbox" name="status" value="active" {{ $lang->status == 1 ? 'checked' : '' }}>
                        <span class="slider round"></span>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="is_default">Đặt làm ngôn ngữ gốc</label>
                </th>
                <td>
                    <label class="switch">
                        <input id="is_default" type="checkbox" name="is_default" value="active" {{ $lang->is_default == 1 ? 'checked' : '' }}>
                        <span class="slider round"></span>
                    </label>
                </td>
            </tr>
        </table>
        <div style="margin-top: 20px;">
            <button type="submit" class="bm-btn-submit">Lưu thay đổi</button>
        </div>
    </form>
</div>
@endsection