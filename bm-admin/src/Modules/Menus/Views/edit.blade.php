@extends('admin::layouts.admin_layout')
@section('title', 'Menu')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Sửa menu</h1>
    </div>
    @php
        $themeLocation = apply_filters('menu_locations');
    @endphp
    <div class="bm-admin-content">
        <form action="{{ admin_url('menus', 'update', $menu->id) }}" method="POST">
            @csrf
            @method('PUT')
            <table class="bm-form-table">
                <tr>
                    <th scope="row">
                        <label for="title">Tiêu đề</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="title" value="{{ old('title', $menu->title) }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="type">Loại Menu</label></th>
                    <td>
                        <select name="type" id="menu_type" class="bm-form-control regular-text" onchange="toggleMenuTypeFields(this.value)">
                            <option value="custom" {{ old('type', $menu->type) == 'custom' ? 'selected' : '' }}>Custom Link (Link tự điền)</option>
                            <option value="page" {{ old('type', $menu->type) == 'page' ? 'selected' : '' }}>Trang (Page)</option>
                            <option value="post" {{ old('type', $menu->type) == 'post' ? 'selected' : '' }}>Bài viết (Post)</option>
                            <option value="category" {{ old('type', $menu->type) == 'category' ? 'selected' : '' }}>Danh mục bài viết (Category)</option>
                        </select>
                    </td>
                </tr>

                <tr id="box_url_custom" class="menu-type-box">
                    <th scope="row"><label for="slug">URL tùy chỉnh</label></th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="slug" value="{{ old('slug', $menu->slug ?? '') }}" placeholder="https://google.com hoặc /lien-he">
                    </td>
                </tr>

                <tr id="box_page" class="menu-type-box" style="display: none;">
                    <th scope="row"><label for="object_id_page">Chọn Trang</label></th>
                    <td>
                        <select name="object_id_page" class="bm-form-control regular-text">
                            <option value="">-- Chọn một trang --</option>
                            @foreach($pages as $page)
                                <option value="{{ $page->id }}" {{ old('object_id_page', $menu->object_id) == $page->id && $menu->type == 'page' ? 'selected' : '' }}>{{ $page->title }}</option>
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
                                <option value="{{ $post->id }}" {{ old('object_id_post', $menu->object_id) == $post->id && $menu->type == 'post' ? 'selected' : '' }}>{{ $post->title }}</option>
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
                                <option value="{{ $cat->id }}" {{ old('object_id_category', $menu->object_id) == $cat->id && $menu->type == 'category' ? 'selected' : '' }}>{{ $cat->title }}</option>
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
                                <option value="{{ $parent->id }}" {{ old('parent_id', $menu->parent_id ?? '') == $parent->id ? 'selected' : '' }}>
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
                            @foreach($themeLocation as $key => $locationName)
                                <option value="{{ $key }}" {{ old('location', $menu->location) == $key ? 'selected' : '' }}>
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
                        {{ form_field_upload('icon', $menu->icon ?? '', $folderUpload); }}
                    </td>
                </tr>
                @php do_action('bm_language_form_field', old('lang', $menu->lang ?? 'vi'), 'edit'); @endphp
                
                <script>
                    function toggleMenuTypeFields(type, isUserChange = false) {
                        // Ẩn tất cả các dòng nhập liệu trước
                        document.querySelectorAll('.menu-type-box').forEach(el => el.style.display = 'none');
                        
                        if (type === 'custom') {
                            document.getElementById('box_url_custom').style.display = '';
                        } else {
                            // Chỉ ép giá trị về '#' nếu đây là hành động do người dùng click thay đổi trên giao diện
                            if (isUserChange) {
                                const slugInput = document.querySelector('input[name="slug"]');
                                if (slugInput) {
                                    slugInput.value = '#';
                                }
                            }

                            // Hiển thị box chọn tương ứng
                            if (type === 'page') {
                                document.getElementById('box_page').style.display = '';
                            } else if (type === 'post') {
                                document.getElementById('box_post').style.display = '';
                            } else if (type === 'category') {
                                document.getElementById('box_category').style.display = '';
                            }
                        }
                    }

                    document.addEventListener("DOMContentLoaded", function() {
                        const menuTypeSelect = document.getElementById('menu_type');
                        
                        if (menuTypeSelect) {
                            // 1. Chạy lần đầu tiên khi load trang (giữ nguyên dữ liệu cũ, không ép về #)
                            toggleMenuTypeFields(menuTypeSelect.value, false);
                            
                            // 2. Lắng nghe sự kiện thay đổi của người dùng
                            menuTypeSelect.addEventListener('change', function() {
                                toggleMenuTypeFields(this.value, true);
                            });
                        }
                    });
                </script>
            </table>
            <div class="bm-btn-group" style="margin-top: 20px;">
                <button type="submit" class="bm-btn-submit">Lưu</button>
            </div>
        </form>
    </div>
@endsection