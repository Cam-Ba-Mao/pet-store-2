@extends('admin::layouts.admin_layout')
@section('title', 'Quản lý Menu')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Thiết lập Menu</h1>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <script>
            window.menuStoreUrl = "{{ admin_url('menus', 'store') }}";
        </script>

        <div class="menu-location-selector">
            <form method="GET" action="{{ admin_url(TAXONOMY) }}" id="filter-location-form">
                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="location_menu">Chọn menu để sửa:</label>
                        <select name="location" id="location_menu" class="bm-form-control">
                            @foreach(apply_filters('menu_locations') as $key => $name)
                                <option value="{{ $key }}" {{ $location == $key ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="lang" value="{{ $lang }}">
                    </div>
                </div>
                <div class="bm-submit-container">
                    <button type="submit" class="bm-btn">Chọn</button>
                </div>
            </form>
        </div>

        <div class="bm-menu-container">
            <!-- CỘT TRÁI: ACCORDION CHỌN MỤC THÊM VÀO MENU -->
            <div class="bm-menu-sidebar">
                <h3>Thêm các mục menu</h3>
                <div class="bm-accordion" data-accordion data-show="true">
                    
                    <!-- Nhóm: Trang -->
                    <div class="bm-accordion-item">
                        <div class="bm-accordion-header">
                            <span>Trang (Page)</span>
                            <i class="icon angle-down"></i>
                        </div>
                        <div class="bm-accordion-content">
                            <div class="bm-accordion-content__inner">
                                <input type="search" class="bm-form-control search-source-input" placeholder="Tìm kiếm trang..." data-target="page-list">
                                <div class="menu-source-list" id="page-list">
                                    @foreach($pages as $page)
                                        <label data-title="{{ strtolower($page->title) }}">
                                            <input type="checkbox" name="menu_items[]" value="{{ $page->id }}" data-type="page" data-title="{{ $page->title }}"> {{ $page->title }}
                                        </label>
                                    @endforeach
                                </div>
                                <button type="button" class="bm-btn btn-sm" onclick="addToMenu('page')">Thêm vào menu</button>
                            </div>
                        </div>
                    </div>

                    <!-- Nhóm: Bài viết -->
                    <div class="bm-accordion-item">
                        <div class="bm-accordion-header">
                            <span>Bài viết (Post)</span>
                            <i class="icon angle-down"></i>
                        </div>
                        <div class="bm-accordion-content">
                            <div class="bm-accordion-content__inner">
                                <input type="search" class="bm-form-control search-source-input" placeholder="Tìm kiếm bài viết..." data-target="post-list">
                                <div class="menu-source-list" id="post-list">
                                    @foreach($posts as $post)
                                        <label data-title="{{ strtolower($post->title) }}">
                                            <input type="checkbox" name="menu_items[]" value="{{ $post->id }}" data-type="post" data-title="{{ $post->title }}"> {{ $post->title }}
                                        </label>
                                    @endforeach
                                </div>
                                <button type="button" class="bm-btn btn-sm" onclick="addToMenu('post')">Thêm vào menu</button>
                            </div>
                        </div>
                    </div>

                    <!-- Nhóm: Danh mục -->
                    <div class="bm-accordion-item">
                        <div class="bm-accordion-header">
                            <span>Danh mục (Category)</span>
                            <i class="icon angle-down"></i>
                        </div>
                        <div class="bm-accordion-content">
                            <div class="bm-accordion-content__inner">
                                <input type="search" class="bm-form-control search-source-input" placeholder="Tìm kiếm danh mục..." data-target="category-list">
                                <div class="menu-source-list" id="category-list">
                                    @foreach($categories as $cat)
                                        <label data-title="{{ strtolower($cat->title) }}">
                                            <input type="checkbox" name="menu_items[]" value="{{ $cat->id }}" data-type="category" data-title="{{ $cat->title }}"> {{ $cat->title }}
                                        </label>
                                    @endforeach
                                </div>
                                <button type="button" class="bm-btn btn-sm" onclick="addToMenu('category')">Thêm vào menu</button>
                            </div>
                        </div>
                    </div>

                    <!-- Nhóm: Thẻ -->
                    <div class="bm-accordion-item">
                        <div class="bm-accordion-header">
                            <span>Thẻ (Tag)</span>
                            <i class="icon angle-down"></i>
                        </div>
                        <div class="bm-accordion-content">
                            <div class="bm-accordion-content__inner">
                                <input type="search" class="bm-form-control search-source-input" placeholder="Tìm kiếm thẻ..." data-target="tag-list">
                                <div class="menu-source-list" id="tag-list">
                                    @foreach($tags as $tag)
                                        <label data-title="{{ strtolower($tag->title) }}">
                                            <input type="checkbox" name="menu_items[]" value="{{ $tag->id }}" data-type="tag" data-title="{{ $tag->title }}"> {{ $tag->title }}
                                        </label>
                                    @endforeach
                                </div>
                                <button type="button" class="bm-btn btn-sm" onclick="addToMenu('tag')">Thêm vào menu</button>
                            </div>
                        </div>
                    </div>

                    <!-- Nhóm: Liên kết tự tạo -->
                    <div class="bm-accordion-item">
                        <div class="bm-accordion-header">
                            <span>Liên kết tự tạo</span>
                            <i class="icon angle-down"></i>
                        </div>
                        <div class="bm-accordion-content">
                            <div class="bm-accordion-content__inner">
                                <div class="bm-field-container">
                                    <div class="bm-form-field">
                                        <label class="bm-field-label" for="custom-menu-url">URL</label>
                                        <input class="bm-form-control" type="text" value="" id="custom-menu-url">
                                    </div>
                                    <div class="bm-form-field">
                                        <label class="bm-field-label" for="custom-menu-title">Tiêu đề liên kết</label>
                                        <input class="bm-form-control" type="text" value="" id="custom-menu-title">
                                    </div>
                                </div>
                                <div class="bm-submit-container">
                                    <button type="button" class="bm-btn btn-sm" onclick="addCustomLinkToMenu()">Thêm vào menu</button>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- CỘT PHẢI: CẤU TRÚC MENU -->
            <div class="bm-menu-main">
                <h3>Cấu trúc menu</h3>
                <div class="bm-menu-main__wrap">
                    <p class="bm-description">
                        Kéo các mục tới vị trí bạn mong muốn. Nhấp chuột vào biểu tượng mũi tên bên phải để thiết lập tuỳ chỉnh cho mỗi mục.
                    </p>
                    <form action="{{ admin_url(TAXONOMY) }}" method="POST" id="update-menu-structure-form">
                        @csrf
                        <input type="hidden" name="action" value="update_bulk_structure">
                        <input type="hidden" name="location" value="{{ $location }}">
                        <input type="hidden" name="lang" value="{{ $lang }}">

                        <ul class="menu-edit-list" id="menu-sortable-list">
                            @foreach($data as $row)
                                @php
                                    $depth = $row->level ?? 0;
                                @endphp
                                <li class="menu-item menu-item-depth-{{ $depth }}" data-id="{{ $row->id }}">
                                    <div class="menu-item-handle-box">
                                        <div class="menu-item-bar" draggable="true">
                                            <div class="menu-item-title">
                                                {{ $row->title }}
                                            </div>
                                            <div class="menu-item-controls">
                                                <span class="menu-item-type">
                                                    {{ ucfirst($row->type) }}
                                                </span>
                                                <i class="fa-solid fa-angle-down menu-toggle-icon" onclick="toggleMenuAccordion(event, this)"></i>
                                            </div>
                                        </div>

                                        <div class="menu-item-settings">
                                            <input type="hidden" name="menu_items[{{ $row->id }}][id]" value="{{ $row->id }}">
                                            
                                            <div class="bm-form-field">
                                                <label class="bm-field-label">Tiêu đề hiển thị</label>
                                                <input class="bm-form-control" type="text" name="menu_items[{{ $row->id }}][title]" value="{{ $row->title }}" required>
                                            </div>

                                            @if($row->type === 'custom')
                                                <div class="bm-form-field">
                                                    <label class="bm-field-label">URL tùy chỉnh</label>
                                                    <input class="bm-form-control" type="text" name="menu_items[{{ $row->id }}][slug]" value="{{ $row->slug }}">
                                                </div>
                                            @else
                                                <input type="hidden" name="menu_items[{{ $row->id }}][slug]" value="{{ $row->slug }}">
                                            @endif

                                            <div class="bm-form-field">
                                                <label class="bm-field-label bm-checkbox-label">
                                                    <input type="checkbox" name="menu_items[{{ $row->id }}][target]" value="_blank" {{ $row->target === '_blank' ? 'checked' : '' }}>
                                                    Mở liên kết trong 1 thẻ mới
                                                </label>
                                            </div>

                                            <div class="bm-form-field">
                                                <label class="bm-field-label">Lớp CSS (tùy chọn)</label>
                                                <input class="bm-form-control" type="text" name="menu_items[{{ $row->id }}][class]" value="{{ $row->class }}" placeholder="vd: menu-highlight font-bold">
                                            </div>

                                            <div class="bm-form-field">
                                                <label class="bm-field-label">Biểu tượng (Icon)</label>
                                                {!! form_field_upload('menu_items[' . $row->id . '][icon]', $row->icon ?? '', $folderUpload) !!}
                                            </div>

                                            <div class="bm-form-field">
                                                <label class="bm-field-label">Menu cha</label>
                                                <select name="menu_items[{{ $row->id }}][parent_id]" class="bm-form-control">
                                                    <option value="">-- Không có (Menu gốc) --</option>
                                                    @foreach($data as $pItem)
                                                        @if($pItem->id !== $row->id)
                                                            <option value="{{ $pItem->id }}" {{ $row->parent_id == $pItem->id ? 'selected' : '' }}>
                                                                {{ $pItem->title }}
                                                            </option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="bm-form-field">
                                                <label class="bm-field-label">Thứ tự</label>
                                                <select name="menu_items[{{ $row->id }}][menu_order]" class="bm-form-control menu-order-select">
                                                </select>
                                            </div>

                                            <div class="menu-item-actions">
                                                <a href="#" class="text-danger remove-menu-item" onclick="event.preventDefault(); deleteMenuItem({{ $row->id }})">Xóa bỏ</a>
                                                <span>ID: {{ $row->id }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- 🌟 Thêm thẻ transport chuẩn WordPress vào đây -->
                                    <ul class="menu-item-transport"></ul>
                                </li>
                            @endforeach
                        </ul>

                        <div class="bm-submit-container">
                            <button type="submit" class="bm-btn-submit">Lưu menu</button>
                        </div>
                    </form>
                </div>
                @foreach($data as $row)
                <form id="delete-form-{{ $row->id }}" 
                    action="{{ admin_url(TAXONOMY, 'delete', $row->id) }}" 
                    method="POST" style="display: none;">
                    @csrf
                    @method('DELETE')
                </form>   
                @endforeach
            </div>
        </div>
    </div>
@endsection