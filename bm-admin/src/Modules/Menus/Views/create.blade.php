@extends('admin::layouts.admin_layout')
@section('title', 'Menu')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Thêm menu</h1>
    </div>
    @php
        $themeLocation = apply_filters('menu_locations');
    @endphp
    <div class="bm-admin-content">
        <form action="{{ admin_url('menus', 'store') }}" method="POST">
            @csrf
            <table class="bm-form-table">
                <tr>
                    <th scope="row">
                        <label for="title">Tiêu đề</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="title" value="{{ old('title') }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="type">Loại Menu</label></th>
                    <td>
                        <select name="type" id="menu_type" class="bm-form-control regular-text" onchange="toggleMenuTypeFields(this.value)">
                            <option value="custom" {{ old('type') == 'custom' ? 'selected' : '' }}>Custom Link (Link tự điền)</option>
                            <option value="page" {{ old('type') == 'page' ? 'selected' : '' }}>Trang (Page)</option>
                            <option value="post" {{ old('type') == 'post' ? 'selected' : '' }}>Bài viết (Post)</option>
                            <option value="category" {{ old('type') == 'category' ? 'selected' : '' }}>Danh mục bài viết (Category)</option>
                        </select>
                    </td>
                </tr>

                <tr id="box_url_custom" class="menu-type-box">
                    <th scope="row"><label for="slug">URL tùy chỉnh</label></th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="slug" value="{{ old('slug') }}" placeholder="https://google.com hoặc /contact">
                    </td>
                </tr>

                <tr id="box_page" class="menu-type-box" style="display: none;">
                    <th scope="row"><label for="object_id_page">Chọn Trang</label></th>
                    <td>
                        <select name="object_id_page" class="bm-form-control regular-text">
                            <option value="">-- Chọn một trang --</option>
                            @foreach($pages as $page)
                                <option value="{{ $page->id }}" {{ old('object_id_page') == $page->id ? 'selected' : '' }}>{{ $page->title }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>

                <tr id="box_post" class="menu-type-box" style="display: none;">
                    <th scope="row"><label for="object_id_post">Chọn Bài viết</label></th>
                    <td>
                        <select name="object_id_post" class="bm-form-control regular-text">
                            <option value="">-- Chọn một bài viết --</option>
                            @foreach($posts as $post)
                                <option value="{{ $post->id }}" {{ old('object_id_post') == $post->id ? 'selected' : '' }}>{{ $post->title }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>

                <tr id="box_category" class="menu-type-box" style="display: none;">
                    <th scope="row"><label for="object_id_category">Chọn Danh mục</label></th>
                    <td>
                        <select name="object_id_category" class="bm-form-control regular-text">
                            <option value="">-- Chọn một danh mục --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('object_id_category') == $cat->id ? 'selected' : '' }}>{{ $cat->title }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="parent_id">Menu cha</label>
                    </th>
                    <td>
                        <select name="parent_id" class="bm-form-control">
                            <option value="">-- Không có (Menu gốc) --</option>
                            @foreach($parents as $parent)
                                <option value="{{ $parent->id }}" {{ old('parent_id') == $parent->id ? 'selected' : '' }}>
                                    {{ str_repeat('— ', $parent->level) }}{{ $parent->title }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="location">Vị trí</label>
                    </th>
                    <td>
                        <select name="location" id="location" class="bm-form-control">
                            @foreach($themeLocation as $index => $locationName)
                                <option value="{{ $index }}" {{ $index == request('location', 'header') ? 'selected' : '' }}>
                                    {{ $locationName }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="icon">Icon</label>
                    </th>
                    <td>
                        {{ form_field_upload('icon', '', $folderUpload); }}
                    </td>
                </tr>
                @php do_action('bm_language_form_field', $lang, 'create'); @endphp
                

                <script>
                    function toggleMenuTypeFields(type) {
                        // 1. Ẩn tất cả các dòng nhập liệu đặc thù của các loại menu
                        document.querySelectorAll('.menu-type-box').forEach(el => el.style.display = 'none');
                        
                        // 2. Kiểm tra type để hiển thị đúng ô input cần thiết
                        if (type === 'custom') {
                            document.getElementById('box_url_custom').style.display = '';
                        } else {
                            // Nếu không phải custom link, tự động điền '#' vào ô input slug
                            const slugInput = document.querySelector('input[name="slug"]');
                            if (slugInput) {
                                slugInput.value = '#';
                            }
                            
                            // Hiển thị box chọn tương ứng với loại menu
                            if (type === 'page') {
                                document.getElementById('box_page').style.display = '';
                            } else if (type === 'post') {
                                document.getElementById('box_post').style.display = '';
                            } else if (type === 'category') {
                                document.getElementById('box_category').style.display = '';
                            }
                        }
                    }

                    // Chạy ngay khi trang vừa tải xong để kiểm tra trạng thái cũ (old value nếu có)
                    document.addEventListener("DOMContentLoaded", function() {
                        const menuTypeSelect = document.getElementById('menu_type');
                        if (menuTypeSelect) {
                            toggleMenuTypeFields(menuTypeSelect.value);
                        }
                    });
                </script>
            </table>
            <button type="submit" class="bm-btn-submit">Lưu</button>
        </form>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const langSelect = document.getElementById('lang');
        if (langSelect) {
            langSelect.addEventListener('change', function() {
                const selectedLang = this.value;
                const urlParams = new URLSearchParams(window.location.search);
                
                // Cập nhật hoặc thêm param lang mới
                urlParams.set('lang', selectedLang);
                
                // Giữ lại các param hiện có (như location, v.v.) và reload lại trang hiện tại
                window.location.href = window.location.pathname + '?' + urlParams.toString();
            });
        }
    });
    </script>
@endsection