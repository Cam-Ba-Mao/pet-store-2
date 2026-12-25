{{-- Một mục menu. Dùng cho cả mục đã lưu và khuôn <template> để JS thêm mục mới. --}}
<li class="menu-item menu-item-depth-{{ $item['depth'] }} {{ $item['invalid'] ? 'menu-item-invalid' : '' }}"
    data-id="{{ $item['id'] }}"
    data-type="{{ $item['type'] }}"
    data-object-id="{{ $item['object_id'] }}"
    data-depth="{{ $item['depth'] }}">
    <div class="menu-item-bar">
        <input type="checkbox" class="menu-item-checkbox" aria-label="Chọn mục menu này">
        <span class="menu-item-title">
            <span class="menu-item-title-text">{{ $item['title'] }}</span>
            @if($item['invalid'])<span class="menu-item-state">(Không hợp lệ)</span>@endif
            <span class="is-submenu">mục phụ</span>
        </span>
        <span class="menu-item-controls">
            <span class="menu-item-type">{{ $item['type_label'] }}</span>
            <button type="button" class="menu-item-toggle" aria-expanded="false" aria-label="Sửa mục menu"><i class="fa-solid fa-caret-down"></i></button>
        </span>
    </div>

    <div class="menu-item-settings">
        @if($item['invalid'])
            <p class="menu-item-warning">Nội dung gốc của mục này đã bị xóa hoặc không còn tồn tại.</p>
        @endif
        <div class="menu-field menu-field-url">
            <label>URL
                <input class="bm-form-control" type="text" data-field="url" maxlength="255" value="{{ $item['url'] }}">
            </label>
        </div>
        <div class="menu-field">
            <label>Tên điều hướng
                <input class="bm-form-control" type="text" data-field="title" maxlength="255" value="{{ $item['title'] }}">
            </label>
        </div>
        <div class="menu-field" data-column="attr_title">
            <label>Thuộc tính tiêu đề
                <input class="bm-form-control" type="text" data-field="attr_title" maxlength="255" value="{{ $item['attr_title'] }}">
            </label>
        </div>
        <div class="menu-field menu-field-check" data-column="target">
            <label><input type="checkbox" data-field="target" value="_blank" {{ $item['target'] === '_blank' ? 'checked' : '' }}> Mở liên kết trong thẻ mới</label>
        </div>
        <div class="menu-field" data-column="class">
            <label>Lớp CSS (tùy chọn)
                <input class="bm-form-control" type="text" data-field="class" maxlength="255" value="{{ $item['class'] }}">
            </label>
        </div>
        <div class="menu-field" data-column="rel">
            <label>Quan hệ liên kết (XFN)
                <input class="bm-form-control" type="text" data-field="rel" maxlength="255" value="{{ $item['rel'] }}">
            </label>
        </div>
        <div class="menu-field" data-column="description">
            <label>Mô tả
                <textarea class="bm-form-control" rows="3" data-field="description" maxlength="1000">{{ $item['description'] }}</textarea>
            </label>
        </div>
        <div class="menu-field menu-field-icon" data-column="icon">
            <span class="menu-field-label">Biểu tượng (tùy chọn)</span>
            {!! form_field_upload('icon', $item['icon'], $folderUpload, 'menu_item_icon_' . $item['id']) !!}
        </div>
        <div class="menu-field-row">
            <div class="menu-field">
                <label>Mục cha <select class="menu-native-select" data-bm-select-init="1" data-control="parent"></select></label>
            </div>
            <div class="menu-field">
                <label>Thứ tự <select class="menu-native-select" data-bm-select-init="1" data-control="order"></select></label>
            </div>
        </div>
        <div class="menu-item-move">
            <span>Di chuyển</span>
            <button type="button" data-move="up">Lên một bậc</button>
            <button type="button" data-move="down">Xuống một bậc</button>
            <button type="button" data-move="out"></button>
            <button type="button" data-move="in"></button>
            <button type="button" data-move="top">Lên trên cùng</button>
        </div>
        <p class="menu-item-original">Bản gốc: <a href="{{ $item['original_url'] }}" target="_blank" rel="noopener">{{ $item['original_title'] }}</a></p>
        <div class="menu-item-actions">
            <button type="button" class="menu-item-delete">Xóa bỏ</button>
            <span class="meta-sep">|</span>
            <button type="button" class="menu-item-cancel">Hủy</button>
        </div>
    </div>
</li>
