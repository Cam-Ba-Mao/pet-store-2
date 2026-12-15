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
                        <option value="none" {{ $productfUpload == 'none' ? 'selected' : '' }}>Không tạo thư mục</option>
                        <option value="m-Y" {{ $productfUpload == 'm-Y' ? 'selected' : '' }}>Theo tháng (m-Y)</option>
                        <option value="d-m-Y" {{ $productfUpload == 'd-m-Y' ? 'selected' : '' }}>Theo ngày (d-m-Y)</option>
                        <option value="m-Y/d" {{ $productfUpload == 'm-Y/d' ? 'selected' : '' }}>Theo ngày trong tháng (m-Y/d)</option>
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

@push('scripts')
<script>
$(document).ready(function() {
    
});
</script>
@endpush
@endsection
