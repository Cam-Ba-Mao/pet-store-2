@extends('admin::layouts.admin_layout')
@section('title', 'Sửa Form')
@section('content')
<div class="bm-admin-title"><h1>Sửa Form: {{ $form->title }}</h1></div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'update', $form->id) }}" method="POST">
        @csrf
        <div class="bm-form-tabs" data-tabs>
            <!-- Tab Header -->
            <div class="bm-tabs-wrapper">
                <ul class="bm-tabs">
                    <li class="bm-tab active" data-tab-target="#fields-tab">Các trường</li>
                    <li class="bm-tab" data-tab-target="#settings-tab">Cài đặt</li>
                </ul>
            </div>
            <!-- Tab Body -->
            <div class="bm-tab-content">
                <!-- TAB 1: FIELDS -->
                <div id="fields-tab" data-tab-content class="show fade-in">
                    @include('bm-forms::admin.component.fields-editor')
                </div>
                <!-- TAB 2: SETTINGS -->
                <div id="settings-tab" data-tab-content>
                    <table class="bm-form-table">
                        <tr>
                            <th scope="row">
                                <label for="title">Tiêu đề</label>
                            </th>
                            <td>
                                <input class="bm-form-control regular-text" type="text" name="title" value="{{ old('title', $form->title) }}" required>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="shortcode">Shortcode</label>
                            </th>
                            <td>
                                <input class="bm-form-control regular-text" disabled type="text" name="shortcode" value="{{ old('slug', $form->shortcode) }}" required>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <span>Google reCaptcha</span>
                            </th>
                            <td>
                                <label class="switch">
                                    <input id="recaptcha" type="checkbox" name="recaptcha" value="1" {{ $form->recaptcha == 1 ? 'checked' : '' }}>
                                    <span class="slider round"></span>
                                </label>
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
                                >{{ old('notification_emails', $form->notification_emails) }}</textarea>
                                <p class="description" style="font-size: 12px; color: #666; margin-top: 5px;">
                                    Nhập các email nhận thông báo khi có lượt gửi form mới. Phân cách nhiều email bằng dấu phẩy <code>,</code> hoặc xuống dòng.
                                    <br>
                                    <em>(Nếu để trống, hệ thống sẽ gửi về email quản trị mặc định).</em>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <span>Google Sheet</span>
                            </th>
                            <td>
                                <label class="switch">
                                    <input id="google_sheet_enable" type="checkbox" name="google_sheet_enable" value="1" {{ $form->google_sheet_enable == 1 ? 'checked' : '' }}>
                                    <span class="slider round"></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="google_sheet_id">Google Sheet ID</label>
                            </th>
                            <td>
                                <input class="bm-form-control regular-text" type="text" name="google_sheet_id" value="{{ old('google_sheet_id', $form->google_sheet_id) }}">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="google_sheet_tab_name">Google Sheet Tab</label>
                            </th>
                            <td>
                                <input class="bm-form-control regular-text" type="text" name="google_sheet_tab_name" value="{{ old('google_sheet_tab_name', $form->google_sheet_tab_name) }}">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label>Link Google Sheet</label>
                            </th>
                            <td>
                                @php
                                    $sheetId = $form->google_sheet_id;
                                    $sheetLink = $sheetId ? "https://docs.google.com/spreadsheets/d/$sheetId" : null;
                                @endphp

                                @if ($sheetLink)
                                    <a href="{{ $sheetLink }}" target="_blank">{{ $sheetLink }}</a>
                                @else
                                    <em>Chưa có Google Sheet ID</em>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <button type="submit" class="bm-btn-submit">Cập nhập</button>
    </form>
</div>
@endsection