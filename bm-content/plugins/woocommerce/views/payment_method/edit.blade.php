@extends('admin::layouts.admin_layout')
@section('title')
    #{{ $paymentMethod->name }}
@endsection
@section('content')
<div class="bm-admin-title"> 
    <h1>#{{ $paymentMethod->name }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url(TAXONOMY, 'update', $paymentMethod->id) }}">
        @csrf
        <table class="bm-form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="sort_order">Thứ tự</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="number" name="sort_order" id="sort_order" value="{{ $paymentMethod->sort_order ?? '' }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="code">Code</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="code" id="code" value="{{ $paymentMethod->code ?? '' }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="input-name">Tên hiển thị</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="name" id="input-name" value="{{ $paymentMethod->name ?? '' }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="description">Mô tả</label>
                    </th>
                    <td>
                        <textarea class="bm-form-control regular-text" name="description" cols="40" rows="4" id="description">{{ $paymentMethod->description ?? '' }}</textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="enabled">Bật / Tắt</label>
                    </th>
                    <td>
                        <label class="switch">
                            <input type="checkbox" name="enabled" id="enabled" value="1" {{ $paymentMethod->enabled == 1 ? 'checked="checked"' : '' }}>
                            <span class="slider round"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label>Icon</label>
                    </th>
                    <td>
                        {{ form_field_upload('icon', $paymentMethod->icon, $folderUpload); }}
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="settings">Cài đặt</label>
                    </th>
                    <td>
                        <textarea class="bm-form-control regular-text" name="settings" cols="40" rows="4" id="settings">{{ old('settings', $paymentMethod->settings ? json_encode($paymentMethod->settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '') }}</textarea>
                    </td>
                </tr>
                @if ($paymentMethod->code === 'vnpay')
                <tr>
                    <th scope="row">
                        <label for="ipn_url">Địa chỉ IPN</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" id="ipn_url" value="{{ url('vnpay-ipn') }}" readonly onclick="this.select()">
                        <p class="bm-description">Khai báo địa chỉ này trong tài khoản VNPay để VNPay tự báo kết quả thanh toán. Website phải có HTTPS và truy cập được từ internet.</p>
                    </td>
                </tr>
                @endif
                <tr>
                    <th scope="row"></th>
                    <td>
                        <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">Cập nhập</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </form>
</div>
@endsection
