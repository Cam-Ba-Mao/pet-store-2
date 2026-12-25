@extends('admin::layouts.admin_layout')
@section('title', 'Tùy chọn sản phẩm')
@section('content')
<div class="bm-admin-title">
    <h1>Tùy chọn sản phẩm</h1>
</div>

<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url('product', 'setting') }}">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="product_per_page">Số sản phẩm trên trang</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="number" name="product_per_page" value="{{ $productPerPage ? $productPerPage : '' }}" id="product_per_page" onkeypress="return is_num(event)">
                    <p class="bm-description">Số sản phẩm được hiển thị tối đa trên 1 trang.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="shipping_fee">Phí giao hàng (đ)</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="shipping_fee" value="{{ number_format($shippingFee) }}" id="shipping_fee" onkeypress="return is_num(event)" onkeyup="this.value = number_format(this.value)">
                    <p class="bm-description">Cộng vào mỗi đơn hàng. Nhập 0 để miễn phí giao hàng.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="order_notify_email">Email nhận đơn hàng mới</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="order_notify_email" value="{{ old('order_notify_email', get_option('order_notify_email')) }}" id="order_notify_email" placeholder="{{ get_option('admin_email') }}">
                    <p class="bm-description">Nhiều email thì cách nhau bằng dấu phẩy. Để trống sẽ gửi đến email quản trị.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="order_email_customer">Gửi email xác nhận cho khách</label>
                </th>
                <td>
                    <select name="order_email_customer" id="order_email_customer" class="form-control">
                        <option value="1" @selected(get_option('order_email_customer', '1') == '1')>Có</option>
                        <option value="0" @selected(get_option('order_email_customer', '1') == '0')>Không</option>
                    </select>
                    <p class="bm-description">Nội dung sửa trong Email Template: <code>order-to-customer</code> và <code>order-to-admin</code>. Đơn VNPay chỉ gửi khi khách đã thanh toán.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="n_related">Số sản phẩm liên quan</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="number" name="n_related" value="{{ get_option('n_related'); }}" id="n_related" onkeypress="return is_num(event)">
                    <p class="bm-description">Hiển thị số sản phẩm liên quan.</p>
                </td>
            </tr>
            <tr>
				<th scope="row">
					<label for="product_folder_upload">Thư mục lưu trữ</label>				
                </th>
				<td>
                    <select name="product_folder_upload" id="product_folder_upload" class="form-control">
                        <option value="none" {{ $productFolderUpload == 'none' ? 'selected' : '' }}>Không tạo thư mục</option>
                        <option value="m-Y" {{ $productFolderUpload == 'm-Y' ? 'selected' : '' }}>Theo tháng (m-Y)</option>
                        <option value="d-m-Y" {{ $productFolderUpload == 'd-m-Y' ? 'selected' : '' }}>Theo ngày (d-m-Y)</option>
                        <option value="m-Y/d" {{ $productFolderUpload == 'm-Y/d' ? 'selected' : '' }}>Theo ngày trong tháng (m-Y/d)</option>
                    </select>
					<p class="bm-description">Nơi lưu trữ dữ liệu media (hình ảnh, video, ...) của sản phẩm.</p>
				</td>
			</tr>
            <tr>
                <th scope="row">
					<label for="product_pic_nophoto">Ảnh nophoto</label>				
                </th>
                <td>
                    {{ form_field_upload('product_pic_nophoto', $productPicNoPhoto ?? '', $productfUpload); }}
                </td>
            </tr>
            <tr>
				<th scope="row">
					<label for="product_category_default">Danh mục mặc định</label>				
                </th>
				<td>
                    <select name="product_category_default" id="product_category_default" class="form-control">
                        @foreach($productCategory as $cat)
                            <option value="{{ $cat->id }}" {{ $cat->id == get_option('product_category_default') ? 'selected' : '' }}>{{ $cat->title}}</option>
                        @endforeach
                    </select>
				</td>
			</tr>
            <tr>
                <th scope="row">
                    <label for="product_category_base">Cơ sở của Chuyên mục</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="product_category_base" value="{{ $productCategoryBase ? $productCategoryBase : '' }}" id="product_category_base" placeholder="category">
                    <p class="bm-description">Nếu bạn thích, bạn có thể nhập chuỗi địa chỉ tuỳ biến cho Chuyên mục tại đây. Ví dụ, sử dụng <code>category</code> sẽ thay đổi các liên kết tới từng thẻ thành <code>https://petstore.com/category/duong-dan-chuyen-muc</code>. Bỏ trống sẽ sử dụng thiết lập mặc định.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="product_slug">Cơ sở của sản phẩm</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="product_slug" value="{{ $productBase ? $productBase : '' }}" id="product_slug" placeholder="blog">
                    <p class="bm-description">Nếu bạn thích, bạn có thể nhập chuỗi địa chỉ tuỳ biến cho Chuyên mục tại đây. Ví dụ, sử dụng <code>blog</code> sẽ thay đổi các liên kết tới từng thẻ thành <code>https://petstore.com/blog/duong-dan-chuyen-muc</code>. Bỏ trống sẽ sử dụng thiết lập mặc định.</p>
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

@endsection
