@extends('admin::layouts.admin_layout')
@section('title', __('admin::options.Tuỳ chọn tổng quan'))
@section('content')
<div class="bm-admin-title">
    <h1>{{ __('admin::options.Tuỳ chọn tổng quan') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}

    <form action="{{ admin_url('options', 'general') }}" method="POST">
        @csrf
        
        <table class="bm-form-table">
            <tr>
                <th>
                    <label for="blogname">{{ __('options::options.Tên website') }}</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="blogname" value="{{ get_option('blogname') }}" id="blogname">
                    @error('blogname')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror
                </td>
            </tr>
            <tr>
                <th>
                    <label for="blogdescription">{{ __('options::options.Khẩu hiệu') }}</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="blogdescription" value="{{ get_option('blogdescription') }}" id="blogdescription">
                    <p class="bm-description">{{ __('options::options.Trong một vài từ, giải thích về trang này viết về gì.') }}</p>
                    @error('blogdescription')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror
                </td>
            </tr>
            <tr class="site-icon-section">
                <th>
                    <label for="favicon">{{ __('options::options.Biểu tượng trang web') }}</label>
                </th>
                <td>
                    <style id="site-icon-url">
                        :root {
                            --site-icon-url: url(<?= upload_url( get_option('favicon') ); ?>);
                        }
                    </style>
                    <div class="site-icon-preview settings" id="site-icon-preview">
                        <div class="direction-wrap">
                            <img class="app-icon-preview" id="app-icon-preview" src="{{ upload_url(get_option('favicon')) ?: bm_admin_directory_uri('html/dist/images/no-thumbnail.png') }}">
                            <div class="site-icon-preview-browser">
                                <svg class="browser-buttons" role="img" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M0 20a6 6 0 1 1 12 0 6 6 0 0 1-12 0Zm18 0a6 6 0 1 1 12 0 6 6 0 0 1-12 0Zm24-6a6 6 0 1 0 0 12 6 6 0 0 0 0-12Z"></path>
                                </svg>
                                <div class="site-icon-preview-tab">
                                    <img class="browser-icon-preview" id="browser-icon-preview" src="{{ upload_url(get_option('favicon')) ?: bm_admin_directory_uri('html/dist/images/no-thumbnail.png') }}">
                                    <div class="site-icon-preview-site-title" id="site-icon-preview-site-title">{{ get_option('blogname') }}</div>
                                    <svg class="close-button" role="img" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M12 13.0607L15.7123 16.773L16.773 15.7123L13.0607 12L16.773 8.28772L15.7123 7.22706L12 10.9394L8.28771 7.22705L7.22705 8.28771L10.9394 12L7.22706 15.7123L8.28772 16.773L12 13.0607Z"></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>
                    {{ form_field_upload('favicon', $favicon ?? ''); }}
                    <p class="bm-description">{{ __('options::options.Favicon là những gì bạn thấy trong các tab trình duyệt. Nó phải là hình vuông và hình ít nhất là 512 x 512 pixel.') }}</p>
                </td>
            </tr>
            <tr>
                <th>
                    <label for="siteurl">{{ __('options::options.Địa chỉ trang web') }}</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="url" name="siteurl" value="{{ get_option('siteurl') }}" id="siteurl">
                    @error('siteurl')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror
                </td>
            </tr>
            <tr>
                <th>
                    <label for="admin_email">{{ __('options::options.Địa chỉ email quản trị') }}</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="email" name="admin_email" value="{{ get_option('admin_email') }}" id="admin_email">
                    <p class="bm-description">{{ __('options::options.Địa chỉ email này được sử dụng cho mục đích quản trị.') }}</p>
                    @error('admin_email')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror
                    @if (get_option('new_admin_email') && get_option('new_admin_email') !== get_option('admin_email'))
                        <div class="bm-admin-notice notice-success" style="margin: 6px 0 0; padding: 8px 12px;">
                            <div class="bm-admin-notice__content">Email quản trị mới (<code>{{ get_option('new_admin_email') }}</code>) đang chờ xác nhận. <a href="{{ admin_url(TAXONOMY, 'cancelPendingEmail') }}">Hủy</a></div>
                        </div>
                    @endif
                </td>
            </tr>
            <tr>
                <th>
                    <label for="users_can_register">{{ __('options::options.Thành viên') }}</label>
                </th>
                <td>
                    <label class="td-label">
                        <input type="hidden" name="users_can_register" value="0">
                        <input type="checkbox" name="users_can_register" value="1" id="users_can_register" {{ get_option('users_can_register') ? 'checked' : '' }}>
                        <span>{{ __('options::options.Ai cũng có thể đăng ký') }}</span>
                    </label>
                </td>
            </tr>
            <tr>
                <th>
                    <label for="default_role">{{ __('options::options.Vai trò thành viên mới') }}</label>
                </th>
                <td>
                    <select class="bm-form-control" name="default_role" id="default_role">
                        @php $current_role = get_option('default_role', 'subscriber'); @endphp
                        <option value="administrator" {{ $current_role == 'administrator' ? 'selected' : '' }}>{{ __('admin::global.Quản lý') }}</option>
                        <option value="editor" {{ $current_role == 'editor' ? 'selected' : '' }}>{{ __('admin::global.Biên tập viên') }}</option>
                        <option value="author" {{ $current_role == 'author' ? 'selected' : '' }}>{{ __('admin::global.Tác giả') }}</option>
                        <option value="contributor" {{ $current_role == 'contributor' ? 'selected' : '' }}>{{ __('admin::global.Cộng tác viên') }}</option>
                        <option value="subscriber" {{ $current_role == 'subscriber' ? 'selected' : '' }}>{{ __('admin::global.Thành viên đăng ký') }}</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th> 
                    <div style="display: flex; gap: 6px; align-items: center;">
                        <label for="bm_lang_admin">{{ __('options::options.Ngôn ngữ của trang') }}</label>
                        <i class="fa fa-language"></i>
                    </div>
                </th>
                <td>
                    <select class="bm-form-control" name="bm_lang_admin" id="bm_lang_admin">
                        @php $current_lang = get_option('bm_lang_admin'); @endphp
                        <option value="vi" {{ $current_lang == 'vi' ? 'selected' : '' }}>Tiếng Việt</option>
                        <option value="en" {{ $current_lang == 'en' ? 'selected' : '' }}>English</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th>
                    <label for="admin_editor">{{ __('options::options.Trình soạn thảo') }}</label>
                </th>
                <td>
                    <select class="bm-form-control" name="admin_editor" id="admin_editor">
                        @foreach (admin_editors() as $key => $editor)
                            <option value="{{ $key }}" @selected(admin_editor() === $key)>{{ $editor['label'] }}</option>
                        @endforeach
                    </select>
                    <p class="bm-description">{{ __('options::options.Áp dụng cho tất cả ô soạn thảo trong trang quản trị.') }}</p>
                    @error('admin_editor')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror
                </td>
            </tr>
            <tr>
                <th>
                    <label for="logo">Logo</label>
                </th>
                <td>
                    {{ form_field_upload('logo', $logo ?? ''); }}
                </td>
            </tr>
            <tr>
                <th>
                    <label for="blog_public">{{ __('options::options.Hiển thị với công cụ tìm kiếm') }}</label>
                </th>
                <td>
                    <div class="td-label">
                        <input type="hidden" name="blog_public" value="1">
                        <input type="checkbox" name="blog_public" value="0" {{ get_option('blog_public') == 0 ? 'checked' : '' }} id="blog_public">
                        <span>{{ __('options::options.Ngăn chặn các công cụ tìm kiếm đánh chỉ mục website này') }}</span>
                    </div>
                    <p class="bm-description">{{ __('options::options.Việc tuân thủ yêu cầu này hoàn toàn phụ thuộc vào các công cụ tìm kiếm.') }}</p>
                </td>
            </tr>
            <tr class="hide">
                <th>
                    <label for="protect_pass">{{ __('options::options.Mật khẩu bảo vệ') }}</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="protect_pass" value="{{ session('user_role') === 'administrator' ? get_option('protect_pass') : '' }}" id="protect_pass">
                </td>
            </tr>
            <tr>
                <th>
                    <label for="maintenance">{{ __('options::options.Bảo trì website') }}</label>
                </th>
                <td>
                    <div class="td-label">
                        <input type="hidden" name="maintenance" value="0">
                        <input type="checkbox" name="maintenance" value="1" {{ get_option('maintenance') ? 'checked' : '' }} id="maintenance">
                    </div>
                </td>
            </tr>
            <tr>
                <th>
                    <label for="maintenance_pass">{{ __('options::options.Mật khẩu bảo trì') }}</label>
                </th>
                <td>
                    <input class="bm-form-control regular-text" type="text" name="maintenance_pass" value="{{ session('user_role') === 'administrator' ? get_option('maintenance_pass') : '' }}" id="maintenance_pass">
                </td>
            </tr>
        </table>
        <div class="submit-section">
            <button type="submit" class="bm-btn-submit">{{ __('options::options.Lưu thay đổi') }}</button>
        </div>
    </form>
</div>

@push('bm_admin_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var maintenanceCheckbox = document.getElementById('maintenance');
    var maintenancePassRow = document
        .getElementById('maintenance_pass')
        .closest('tr');

    function toggleMaintenancePass() {
        if (maintenanceCheckbox.checked) {
            maintenancePassRow.style.display = '';
        } else {
            maintenancePassRow.style.display = 'none';
        }
    }

    // Lắng nghe sự kiện change
    maintenanceCheckbox.addEventListener('change', toggleMaintenancePass);

    // Trigger khi load trang
    toggleMaintenancePass();
});
</script>
@endpush
@endsection