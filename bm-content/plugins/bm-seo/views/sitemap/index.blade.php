@extends('admin::layouts.admin_layout')
@section('title', 'Cấu hình Sitemap')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Cấu hình Sitemap</h1>         
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <p>Trang này cho phép bạn cập nhật sitemap của trang web.</p>
        <form action="{{ admin_url(TAXONOMY, 'sitemap') }}" method="POST" accept-charset="utf-8">
            @csrf
            <table class="bm-form-table">
                <tr>
                    <th scope="row">
                        <label>Sitemap URL</label>
                    </th>
                    <td class="text-bold">
                        <a href="{{ $sitemapUrl }}" target="_blank">{{ $sitemapUrl }}</a>
                        <a href="{{ $sitemapUrl }}" class="bm-btn" download="sitemap.xml">Tải về</a>

                        @if((int) get_option('blog_public', 1) === 0)
                            <p class="bm-description text-danger" style="color: #dc3545; margin-top: 8px;">
                                ⚠️ Cảnh báo: Website đang bật tùy chọn <em>"Ngăn chặn các công cụ tìm kiếm đánh chỉ mục"</em>. <br>Toàn bộ các đường dẫn trong Sitemap sẽ bị gắn thẻ <code>noindex,nofollow</code>.<br>
                                <a href="{{ admin_url('options') }}" style="color: #337ab7; text-decoration: underline;">Cấu hình lại tại đây</a>
                            </p>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label>Kích hoạt hỗ trợ</label>							
                    </th>
                    <td>
                        <ul class="group-checkbox">
                            @php
                                // Trường hợp lần đầu cài đặt chưa có option thì mặc định tick cả 3
                                $enabledPosttypes = old('posttypes', $posttypes);
                            @endphp
                            <li>
                                <div>
                                    <input type="checkbox" name="posttypes[]" value="page" id="posttypes[page]" {{ in_array('page', $enabledPosttypes) ? 'checked' : '' }}>
                                    <label for="posttypes[page]">Trang (Page)</label>
                                </div>
                            </li>
                            <li>
                                <div>
                                    <input type="checkbox" name="posttypes[]" value="post" id="posttypes[post]" {{ in_array('post', $enabledPosttypes) ? 'checked' : '' }}>
                                    <label for="posttypes[post]">Bài viết (Post)</label>
                                </div>
                            </li>
                            <li>
                                <div>
                                    <input type="checkbox" name="posttypes[]" value="category" id="posttypes[category]" {{ in_array('category', $enabledPosttypes) ? 'checked' : '' }}>
                                    <label for="posttypes[category]">Danh mục bài viết (Category)</label>
                                </div>
                            </li>
                            
                            {{-- Hook cho các plugin khác (Ví dụ: WooCommerce thêm Sản phẩm, Danh mục sản phẩm) --}}
                            @php do_action('bm_sitemap_posttypes_settings_checkbox', $enabledPosttypes); @endphp
                        </ul>
                        <p class="bm-description">Chọn các loại bài đăng để kích hoạt hiển thị trong Sitemap.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"></th>
                    <td>
                        <button name="submitted" type="submit" class="bm-btn-submit">Cập nhật</button>
                    </td>
                </tr>
            </table>
        </form>
    </div>
@endsection