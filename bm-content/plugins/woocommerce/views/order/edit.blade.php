@extends('admin::layouts.admin_layout')
@section('title', 'Chi tiết đơn hàng #{{ $order->order_code }}')
@section('content')
<div class="bm-admin-title"> 
    <h1>Chi tiết đơn hàng #{{ $order->order_code }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url(TAXONOMY, 'update', $order->id) }}">
        @csrf
        @method('PUT')
        <div class="metabox">
            <div class="metabox__header">
                <h3>Thông tin đơn hàng</h3>
                <div class="metabox__actions">
                    <div class="metabox__btn down"></div>
                </div>
            </div>
            <div class="metabox__inside">
                <table class="bm-form-table">
                    <tr>
                        <th scope="row">
                            <label for="customer_name">Khách hàng</label>
                        </th>
                        <td>
                            <input type="text" class="bm-form-control regular-text" id="customer_name" value="{{ $order->customer_name }}">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="customer_phone">SĐT</label>
                        </th>
                        <td>
                            <input type="text" class="bm-form-control regular-text" id="customer_phone" value="{{ $order->customer_phone }}">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="customer_email">Email</label>
                        </th>
                        <td>
                            <input type="text" class="bm-form-control regular-text" id="customer_email" value="{{ $order->customer_email }}">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="customer_address">Địa chỉ</label>
                        </th>
                        <td>
                            <input type="text" class="bm-form-control regular-text" id="customer_address" value="{{ $order->customer_address }}">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="customer_note">Ghi chú</label>
                        </th>
                        <td>
                            <textarea class="bm-form-control" id="customer_note" name="customer_note">{{ $order->customer_note }}</textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="status">Trạng thái</label>
                        </th>
                        <td>
                            <select name="status" id="status" class="bm-form-control">
                                <option value="pending" {{ $order->status == 'pending' ? 'selected' : '' }}>Chờ xử lý</option>
                                <option value="processing" {{ $order->status == 'processing' ? 'selected' : '' }}>Đang xử lý</option>
                                <option value="completed" {{ $order->status == 'completed' ? 'selected' : '' }}>Hoàn thành</option>
                                <option value="cancelled" {{ $order->status == 'cancelled' ? 'selected' : '' }}>Đã hủy</option>
                                <option value="failed" {{ $order->status == 'failed' ? 'selected' : '' }}>Thanh toán lỗi</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="payment_method_id">Phương thức thanh toán</label>
                        </th>
                        <td>
                            <select name="payment_method_id" id="payment_method_id" class="bm-form-control">
                                @foreach($paymentMethod as $method)
                                    <option value="{{ $method->id }}" {{ $order->payment_method_id == $method->id ? 'selected' : '' }}>
                                        {{ $method->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="subtotal">Tạm tính</label>
                        </th>
                        <td>
                            <input type="text" class="bm-form-control regular-text" id="subtotal" value="{{ number_format($order->subtotal) }}đ" readonly>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="shipping_fee">Phí vận chuyển</label>
                        </th>
                        <td>
                            <input type="text" class="bm-form-control regular-text" id="shipping_fee" value="{{ number_format($order->shipping_fee) }}đ" readonly>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="tax">Thuế</label>
                        </th>
                        <td>
                            <input type="text" class="bm-form-control regular-text" id="tax" value="{{ number_format($order->tax) }}đ" readonly>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="tax">Giảm giá</label>
                        </th>
                        <td>
                            <input type="text" class="bm-form-control regular-text" id="tax" value="{{ number_format($order->discount_amount) }}đ ({{ $order->coupon_code }})" readonly>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="tax">Tổng cộng</label>
                        </th>
                        <td>
                            <input type="text" class="bm-form-control regular-text" id="tax" value="{{ number_format($order->total) }}đ" readonly>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        <h3 class="mt-4">Sản phẩm đã đặt</h3>
        <table class="bm-table-list">
            <thead>
                <tr>
                    <th>Ảnh</th>
                    <th>Sản phẩm</th>
                    <th>Biến thể</th>
                    <th>Số lượng</th>
                    <th>Giá</th>
                    <th>Tổng</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    @php
                        $variation = $item->variation;
                        $thumbnail = $variation && $variation->thumbnail
                            ? upload_url($variation->thumbnail)
                            : ($item->product && $item->product->thumbnail
                                ? upload_url($item->product->thumbnail)
                                : null);
                    @endphp
                    <tr>
                        <td>
                            @if ($thumbnail)
                                <img src="{{ $thumbnail }}" alt="Ảnh" width="60">
                            @endif
                        </td>
                        <td>
                            {{ $item->product_title }}
                            @if ($variation && $variation->sku)
                                <br><small class="text-muted">SKU: {{ $variation->sku }}</small>
                            @endif
                        </td>
                        <td>
                            @if ($variation && $variation->variationValues->count())
                                @foreach ($variation->variationValues as $vvalue)
                                    <div>
                                        <span class="bm-badge bg-info">
                                            {{ $vvalue->attribute->label ?? $vvalue->attribute->name }}:
                                            {{ $vvalue->attributeValue->value }}
                                        </span>
                                    </div>
                                @endforeach
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ number_format($item->price) }}đ</td>
                        <td>{{ number_format($item->total) }}đ</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <button type="submit" class="bm-btn-submit">Cập nhật</button>
    </form>
</div>
@endsection
