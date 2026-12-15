@extends('admin::layouts.admin_layout')
@section('title', 'Thêm Mã giảm giá')
@section('content')
<div class="bm-admin-title"> 
    <h1>Thêm Mã giảm giá</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url(TAXONOMY, 'store') }}">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="title">Chương trình</label>
                </th>
                <td>
                    <input class="bm-form-control large-text" type="text" name="title" value="" id="title" autofocus="1" required="1">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="code">Mã Coupon</label>
                </th>
                <td>
                    <input class="bm-form-control large-text" type="text" name="code" value="" id="code" autofocus="1" required="1">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="discount_type">Kiểu giảm</label>
                </th>
                <td>
                    <select name="discount_type" id="discount_type" class="form-control">
                        <option value="fixed">Cố định</option>
                        <option value="percent">Phần trăm</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="discount_amount">Giá trị giảm</label>
                </th>
                <td>
                    <input class="bm-form-control large-text" type="text" name="discount_amount" value="" id="discount_amount" onkeypress="return is_num(event)" autofocus="1" required="1">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="min_order_amount">Đơn hàng tối thiểu</label>
                </th>
                <td>
                    <input class="bm-form-control large-text" type="text" name="min_order_amount" value="" id="min_order_amount" autofocus="1" required="1">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="max_usage">Số lần sử dụng tối đa</label>
                </th>
                <td>
                    <input class="bm-form-control large-text" type="number" name="max_usage" value="" id="max_usage" onkeypress="return is_num(event)" autofocus="1" required="1">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="start_at">Thời gian bắt đầu</label>
                </th>
                <td>
                    <input class="bm-form-control large-text initDatepicker" type="text" name="start_at"
                        value="" id="start_at" required="1">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="end_at">Thời gian kết thúc</label>
                </th>
                <td>
                    <input class="bm-form-control large-text initDatepicker" type="text" name="end_at"
                        value="" id="end_at" required="1">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <input class="bm-btn-submit" type="submit" name="submitted" value="Lưu thay đổi">
                </th>
            </tr>
        </table>
    </form>
</div>
@push('scripts')

@endpush
@endsection