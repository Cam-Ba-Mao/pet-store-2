@extends('admin::layouts.admin_layout')
@section('title', 'Menu')
@section('content')
    <div class="menu-screen-options">
        <div class="menu-screen-options__panel" id="menu-screen-options" hidden>
            <fieldset>
                <legend>Các hộp</legend>
                @foreach($types as $type => $config)
                    <label><input type="checkbox" data-screen-box="{{ $type }}" checked> {{ $config['plural'] }}</label>
                @endforeach
                <label><input type="checkbox" data-screen-box="custom" checked> Liên kết tự tạo</label>
            </fieldset>
            <fieldset>
                <legend>Hiển thị thuộc tính nâng cao của menu</legend>
                <label><input type="checkbox" data-screen-column="target" checked> Mở trong thẻ mới</label>
                <label><input type="checkbox" data-screen-column="class" checked> Lớp CSS</label>
                <label><input type="checkbox" data-screen-column="icon" checked> Biểu tượng</label>
                <label><input type="checkbox" data-screen-column="attr_title"> Thuộc tính tiêu đề</label>
                <label><input type="checkbox" data-screen-column="rel"> Quan hệ liên kết (XFN)</label>
                <label><input type="checkbox" data-screen-column="description"> Mô tả</label>
            </fieldset>
        </div>
        <button type="button" class="menu-screen-options__toggle" aria-expanded="false" aria-controls="menu-screen-options">
            Tùy chọn hiển thị <i class="fa-solid fa-caret-down"></i>
        </button>
    </div>

    @include('menus::partials.head', ['tab' => 'edit'])

    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}

        <div class="manage-menus">
            @if(!$menus)
                <span>Tạo menu đầu tiên của bạn ở bên dưới.</span>
            @elseif(count($menus) === 1 && !$isNew)
                <span>Sửa menu của bạn ở bên dưới, hoặc <a href="{{ admin_url('menus', '', ['menu' => 0, 'lang' => $lang]) }}">tạo menu mới</a>. Đừng quên lưu thay đổi!</span>
            @else
                <form method="GET" action="{{ admin_url('menus') }}">
                    <input type="hidden" name="lang" value="{{ $lang }}">
                    <label for="select-menu-to-edit">Chọn menu để sửa:</label>
                    <select name="menu" id="select-menu-to-edit" class="menu-native-select" data-bm-select-init="1">
                        @if($isNew)<option value="0" selected>— Chọn —</option>@endif
                        @foreach($menus as $key => $menu)
                            @php
                                $names = array_intersect_key($locations, array_filter($assignments, fn ($assigned) => $assigned === (string) $key));
                            @endphp
                            <option value="{{ $key }}" {{ (string) $key === $current ? 'selected' : '' }}>{{ $menu['name'] }}{{ $names ? ' (' . implode(', ', $names) . ')' : '' }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="bm-btn">Chọn</button>
                    <span>hoặc <a href="{{ admin_url('menus', '', ['menu' => 0, 'lang' => $lang]) }}">tạo menu mới</a>. Đừng quên lưu thay đổi!</span>
                </form>
            @endif
        </div>

        <div class="nav-menus-frame" id="nav-menus-frame" data-items-url="{{ admin_url('menus', 'items') }}" data-lang="{{ $lang }}">
            {{-- CỘT TRÁI --}}
            <div class="menu-settings-column {{ $isNew ? 'is-disabled' : '' }}" {{ $isNew ? 'inert' : '' }}>
                <h2>Thêm mục menu</h2>
                <div class="bm-accordion menu-sources" data-accordion data-show="true">
                    @foreach($types as $type => $config)
                        <div class="bm-accordion-item menu-source" data-source="{{ $type }}" data-type-label="{{ $config['label'] }}">
                            <div class="bm-accordion-header">
                                <span>{{ $config['plural'] }}</span>
                                <i class="icon angle-down"></i>
                            </div>
                            <div class="bm-accordion-content"><div class="bm-accordion-content__inner">
                                <div class="menu-source__tabs" role="tablist">
                                    <button type="button" role="tab" class="active" data-source-tab="recent">Mới nhất</button>
                                    <button type="button" role="tab" data-source-tab="all">Xem tất cả</button>
                                    <button type="button" role="tab" data-source-tab="search">Tìm kiếm</button>
                                </div>
                                <div class="menu-source__panel" data-source-panel="recent">
                                    <ul class="menu-source__list">
                                        @forelse($sources[$type]['items'] as $entry)
                                            <li>
                                                <label><input type="checkbox" value="{{ $entry['id'] }}" data-title="{{ $entry['title'] }}" data-url="{{ $entry['url'] }}"> {{ $entry['title'] }}{{ $entry['front'] ? ' — Trang chủ' : '' }}</label>
                                            </li>
                                        @empty
                                            <li class="menu-source__empty">Không có mục nào.</li>
                                        @endforelse
                                    </ul>
                                </div>
                                <div class="menu-source__panel" data-source-panel="all" hidden>
                                    <div class="menu-source__pages"></div>
                                    <ul class="menu-source__list"></ul>
                                </div>
                                <div class="menu-source__panel" data-source-panel="search" hidden>
                                    <input type="search" class="bm-form-control" placeholder="Tìm kiếm" aria-label="Tìm {{ mb_strtolower($config['plural']) }}">
                                    <ul class="menu-source__list"></ul>
                                </div>
                                <div class="menu-source__actions">
                                    <label><input type="checkbox" class="menu-source__all"> Chọn toàn bộ</label>
                                    <button type="button" class="bm-btn menu-source__add">Thêm vào menu</button>
                                </div>
                            </div></div>
                        </div>
                    @endforeach

                    <div class="bm-accordion-item menu-source" data-source="custom" data-type-label="Liên kết tự tạo">
                        <div class="bm-accordion-header">
                            <span>Liên kết tự tạo</span>
                            <i class="icon angle-down"></i>
                        </div>
                        <div class="bm-accordion-content"><div class="bm-accordion-content__inner">
                            <div class="menu-field"><label>URL <input class="bm-form-control" type="text" id="custom-menu-url" maxlength="255" placeholder="https://"></label></div>
                            <div class="menu-field"><label>Nội dung liên kết <input class="bm-form-control" type="text" id="custom-menu-title" maxlength="255"></label></div>
                            <div class="menu-source__actions">
                                <span></span>
                                <button type="button" class="bm-btn menu-source__add">Thêm vào menu</button>
                            </div>
                        </div></div>
                    </div>
                </div>
            </div>

            {{-- CỘT PHẢI --}}
            <div class="menu-management">
                <h2>Cấu trúc menu</h2>
                <form action="{{ admin_url('menus', $isNew ? 'store' : 'update') }}" method="POST" id="update-nav-menu" class="menu-edit" autocomplete="off">
                    @csrf
                    <input type="hidden" name="lang" value="{{ $lang }}">
                    @unless($isNew)
                        <input type="hidden" name="menu" value="{{ $current }}">
                        <input type="hidden" name="menu_data" value="">
                    @endunless

                    <div class="menu-edit__header">
                        <label for="menu-name">Tên menu</label>
                        <input type="text" class="bm-form-control" name="menu_name" id="menu-name" maxlength="100" required
                            value="{{ old('menu_name', $isNew ? '' : $menus[$current]['name']) }}" {{ $isNew ? 'autofocus' : '' }}>
                        <button type="submit" class="bm-btn-submit">{{ $isNew ? 'Tạo menu' : 'Lưu menu' }}</button>
                    </div>

                    <div class="menu-edit__body">
                        @if($isNew)
                            <p>Đặt tên cho menu, sau đó nhấn Tạo menu.</p>
                        @else
                            <p class="menu-instructions" data-when="filled">Kéo các mục theo thứ tự bạn muốn. Nhấp vào mũi tên bên phải mỗi mục để xem thêm tùy chọn cấu hình.</p>
                            <p class="menu-instructions" data-when="empty">Thêm mục menu từ cột bên trái.</p>

                            <div class="menu-bulk" data-when="filled">
                                <label><input type="checkbox" class="menu-bulk__toggle"> Chọn hàng loạt</label>
                                <button type="button" class="menu-bulk__remove" disabled>Xóa các mục đã chọn</button>
                            </div>

                            <ul class="menu-edit-list" id="menu-to-edit">
                                @foreach($items as $item)
                                    @include('menus::partials.item', ['item' => $item])
                                @endforeach
                            </ul>

                            <div class="menu-bulk" data-when="filled">
                                <label><input type="checkbox" class="menu-bulk__toggle"> Chọn hàng loạt</label>
                                <button type="button" class="menu-bulk__remove" disabled>Xóa các mục đã chọn</button>
                            </div>
                            <p class="menu-bulk__pending" hidden>Danh sách mục được chọn để xóa: <em></em></p>
                        @endif

                        <div class="menu-settings">
                            <h3>Cài đặt menu</h3>
                            <fieldset>
                                <legend>Tự động thêm trang</legend>
                                <div><label><input type="checkbox" name="auto_add" value="1" {{ !$isNew && $menus[$current]['auto_add'] ? 'checked' : '' }}> Tự động thêm các trang cấp cao nhất mới vào menu này</label></div>
                            </fieldset>
                            @if($locations)
                                <fieldset>
                                    <legend>Vị trí hiển thị</legend>
                                    <div>
                                        @foreach($locations as $location => $name)
                                            @php $assigned = $assignments[$location]; @endphp
                                            <label>
                                                <input type="checkbox" name="menu_locations[]" value="{{ $location }}" {{ ($isNew ? $useLocation === (string) $location : $assigned === $current) ? 'checked' : '' }}>
                                                {{ $name }}
                                                @if($assigned !== '' && $assigned !== $current)
                                                    <em>(Hiện đang dùng: {{ $menus[$assigned]['name'] }})</em>
                                                @endif
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endif
                        </div>
                    </div>

                    <div class="menu-edit__footer">
                        @unless($isNew)
                            <button type="submit" class="menu-delete" form="delete-nav-menu">Xóa menu</button>
                        @endunless
                        <button type="submit" class="bm-btn-submit">{{ $isNew ? 'Tạo menu' : 'Lưu menu' }}</button>
                    </div>
                </form>

                @unless($isNew)
                    <form action="{{ admin_url('menus', 'delete') }}" method="POST" id="delete-nav-menu">
                        @csrf
                        <input type="hidden" name="menu" value="{{ $current }}">
                        <input type="hidden" name="lang" value="{{ $lang }}">
                    </form>
                    <template id="menu-item-template">
                        @include('menus::partials.item', ['item' => [
                            'id' => '__ID__', 'type' => '', 'type_label' => '', 'object_id' => '', 'title' => '', 'url' => '',
                            'target' => '', 'class' => '', 'icon' => '', 'attr_title' => '', 'rel' => '', 'description' => '', 'depth' => 0, 'invalid' => false,
                            'original_title' => '', 'original_url' => '',
                        ]])
                    </template>
                @endunless
            </div>
        </div>
    </div>
@endsection
