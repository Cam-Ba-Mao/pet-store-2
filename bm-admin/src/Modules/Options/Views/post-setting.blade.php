@extends('admin::layouts.admin_layout')
@section('title', __('options::options.Tùy chọn bài viết'))
@section('content')
<div class="bm-admin-title">
    <h1>{{ __('options::options.Tùy chọn bài viết') }}</h1>
</div>

<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url('options', 'post') }}">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">
                    <label for="posts_per_page">{{ __('options::options.Số bài viết trên trang') }}</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="number" name="posts_per_page" value="{{ $postsPerPage ? $postsPerPage : '' }}" id="posts_per_page" onkeypress="return is_num(event)">
                    <p class="bm-description">{{ __('options::options.Số bài viết được hiển thị tối đa trên 1 trang.') }}</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="n_related">{{ __('options::options.Số bài viết liên quan') }}</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="number" name="n_related" value="{{ get_option('n_related'); }}" id="n_related" onkeypress="return is_num(event)">
                    <p class="bm-description">{{ __('options::options.Hiển thị số bài viết liên quan.') }}</p>
                </td>
            </tr>
            <tr>
				<th scope="row">
					<label for="folder_upload">{{ __('options::options.Thư mục lưu trữ') }}</label>				
                </th>
				<td>
                    <select name="folder_upload" id="folder_upload" class="form-control">
                        <option value="none" {{ $folderUpload == 'none' ? 'selected' : '' }}>{{ __('options::options.Không tạo thư mục') }}</option>
                        <option value="m-Y" {{ $folderUpload == 'm-Y' ? 'selected' : '' }}>{{ __('options::options.Theo tháng (m-Y)') }}</option>
                        <option value="d-m-Y" {{ $folderUpload == 'd-m-Y' ? 'selected' : '' }}>{{ __('options::options.Theo ngày (d-m-Y)') }}</option>
                        <option value="m-Y/d" {{ $folderUpload == 'm-Y/d' ? 'selected' : '' }}>{{ __('options::options.Theo ngày trong tháng (m-Y/d)') }}</option>
                    </select>
					<p class="bm-description">{{ __('options::options.Nơi lưu trữ dữ liệu media (hình ảnh, video, ...) của bài viết.') }}</p>
				</td>
			</tr>
            <tr>
                <th scope="row">
					<label for="pic_nophoto">{{ __('options::options.Ảnh nophoto') }}</label>				
                </th>
                <td>
                    {{ form_field_upload('pic_nophoto', $picNoPhoto ?? '', $fUpload); }}
                </td>
            </tr>
            <tr>
				<th scope="row">
					<label for="category_default">{{ __('options::options.Danh mục mặc định') }}</label>				
                </th>
				<td>
                    <select name="category_default" id="category_default" class="form-control">
                        @foreach($category as $cat)
                            <option value="{{ $cat->id }}" {{ $cat->id == get_option('category_default') ? 'selected' : '' }}>{{ $cat->title}}</option>
                        @endforeach
                    </select>
				</td>
			</tr>
            <tr>
                <th scope="row">
                    <label for="category_base">{{ __('options::options.Cơ sở của Chuyên mục') }}</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="category_base" value="{{ $categoryBase ? $categoryBase : '' }}" id="category_base" placeholder="">
                    <p class="bm-description">{!! __('options::options.Nếu bạn thích, bạn có thể nhập chuỗi địa chỉ tuỳ biến cho Chuyên mục tại đây. Ví dụ, sử dụng <code>category</code> sẽ thay đổi các liên kết tới từng thẻ thành <code>https://petstore.com/category/duong-dan-chuyen-muc</code>. Bỏ trống sẽ sử dụng thiết lập mặc định.') !!}</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="strip_category_base_active">{{ __('options::options.Gỡ prefix Chuyên mục') }}</label>
                </th>
                <td>
                    <label class="switch">
                        <input id="strip_category_base_active" type="checkbox" name="strip_category_base_active" value="1" @checked(get_option('strip_category_base_active') == 1)>
                        <span class="slider round"></span>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="post_slug">{{ __('options::options.Cơ sở của Bài viết') }}</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="post_slug" value="{{ $postBase ? $postBase : '' }}" id="post_slug" placeholder="">
                    <p class="bm-description">{!! __('options::options.Nếu bạn thích, bạn có thể nhập chuỗi địa chỉ tuỳ biến cho Chuyên mục tại đây. Ví dụ, sử dụng <code>blog</code> sẽ thay đổi các liên kết tới từng thẻ thành <code>https://petstore.com/blog/duong-dan-chuyen-muc</code>. Bỏ trống sẽ sử dụng thiết lập mặc định.') !!}</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="permalink_structure">{{ __('options::options.Cấu trúc đường dẫn cố định') }}</label>
                </th>
                <td>
                    <div class="permalink-custom">
                        <code>{!! home_url() !!}</code>
                        <input class="bm-form-control regular-text" type="text" name="permalink_structure" 
                            value="{{ get_option('permalink_structure', '/%postname%/') }}" id="permalink_structure" placeholder="/%postname%/">
                    </div>                   
                    <div class="bm-permalink-tags">
                        <p class="bm-description">{{ __('options::options.Nhấp vào các thẻ dưới đây để thêm vào cấu trúc:') }}</p>
                        {{-- <button type="button" class="bm-btn btn-add-tag" data-tag="%post_id%">%post_id%</button> --}}
                        <button type="button" class="bm-btn btn-add-tag" data-tag="%category%">%category%</button>
                        <button type="button" class="bm-btn btn-add-tag" data-tag="%postname%">%postname%</button>
                    </div>
                    <p class="bm-description" style="margin-top: 5px;">
                        {{ __('options::options.Ví dụ:') }} <code>/%category%/%postname%/</code> {{ __('options::options.Sẽ tạo link dạng') }} <code>/danh-muc/ten-bai-viet</code>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <input class="bm-btn-submit" type="submit" name="submitted" value="{{ __('options::options.Lưu thay đổi') }}">
                </th>
            </tr>
        </table>
    </form>
</div>

@push('bm_admin_scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('permalink_structure');
    const buttons = document.querySelectorAll('.btn-add-tag');

    // Hàm kiểm tra chuỗi để toggle class active cho các nút
    function updateTagButtonStates() {
        const currentText = input.value;
        buttons.forEach(button => {
            const tag = button.getAttribute('data-tag');
            if (currentText.includes(tag)) {
                button.classList.add('active');
            } else {
                button.classList.remove('active');
            }
        });
    }

    // 1. Chạy lần đầu khi tải trang
    updateTagButtonStates();

    // 2. Lắng nghe khi người dùng tự gõ/xóa tay
    input.addEventListener('input', updateTagButtonStates);

    // 3. Xử lý Bật/Tắt (Toggle) khi click vào nút tag
    buttons.forEach(button => {
        button.addEventListener('click', function() {
            const tag = this.getAttribute('data-tag');
            let text = input.value;

            // TRƯỜNG HỢP XÓA: Nếu tag đã tồn tại trong input thì tiến hành xóa đi
            if (text.includes(tag)) {
                // Định nghĩa biểu thức chính quy để xóa sạch tag, bao gồm cả dấu gạch chéo dư thừa nếu có
                // Ví dụ: /%postname%/ -> / hoặc /%postname% -> /
                const regexLeadingSlash = new RegExp('\\/' + tag, 'g');
                const regexPlain = new RegExp(tag, 'g');

                if (text.includes('/' + tag)) {
                    text = text.replace(regexLeadingSlash, '');
                } else {
                    text = text.replace(regexPlain, '');
                }

                // Dọn dẹp nếu vô tình để lại 2 dấu gạch chéo liên tiếp // thành /
                text = text.replace(/\/{2,}/g, '/');
                
                input.value = text;
                updateTagButtonStates();
                input.focus();
                return; // Ngắt hàm tại đây, không chạy xuống phần chèn thêm nữa
            }

            // TRƯỜNG HỢP CHÈN MỚI: Nếu chưa có tag thì thực hiện chèn tại vị trí con trỏ
            const startPos = input.selectionStart;
            const endPos = input.selectionEnd;
            
            let insertText = tag;
            if (startPos > 0 && text.charAt(startPos - 1) !== '/' && !insertText.startsWith('/')) {
                insertText = '/' + insertText;
            }
            if (endPos < text.length && text.charAt(endPos) !== '/' && !insertText.endsWith('/')) {
                insertText = insertText + '/';
            }

            input.value = text.substring(0, startPos) + insertText + text.substring(endPos, text.length);
            
            updateTagButtonStates();

            // Trả con trỏ về cuối tag vừa chèn
            const newCursorPos = startPos + insertText.length;
            input.setSelectionRange(newCursorPos, newCursorPos);
            input.focus();
        });
    });
});
</script>
@endpush
@endsection
