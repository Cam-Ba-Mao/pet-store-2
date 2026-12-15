<ul class="sortable-list">
    @foreach($items as $row)
        <li class="menu-item" data-id="{{ $row->id }}">
            <div class="menu-item-handle-box">
                <div class="menu-item-bar">
                    <div class="menu-item-title">{{ $row->title }}</div>
                    <div class="menu-item-controls">
                        <span class="menu-item-type">{{ ucfirst($row->type) }}</span>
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

                    <!-- 🌟 1. SELECT CHỌN MENU CHA THỦ CÔNG -->
                    <div class="bm-form-field">
                        <label class="bm-field-label">Menu cha</label>
                        <select name="menu_items[{{ $row->id }}][parent_id]" class="bm-form-control menu-parent-select">
                            <option value="">-- Không có (Menu gốc) --</option>
                            @foreach($treeMenus as $pItem)
                                @if($pItem->id !== $row->id)
                                    <option value="{{ $pItem->id }}" {{ $row->parent_id == $pItem->id ? 'selected' : '' }}>
                                        {{ $pItem->title }}
                                    </option>
                                    {{-- Nếu bạn muốn hỗ trợ chọn sâu hơn các cấp con trong select box, có thể render phẳng danh sách menu ở Controller truyền sang --}}
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <!-- 🌟 2. SELECT CHỌN THỨ TỰ THỦ CÔNG -->
                    <div class="bm-form-field">
                        <label class="bm-field-label">Thứ tự</label>
                        <select name="menu_items[{{ $row->id }}][menu_order]" class="bm-form-control menu-order-select">
                            <option value="{{ $row->menu_order }}">{{ $row->menu_order + 1 }}</option>
                        </select>
                    </div>

                    <!-- Hidden input lưu parent_id & menu_order để JS cập nhật tự động trước khi submit -->
                    <input type="hidden" class="menu-parent-id" name="menu_items[{{ $row->id }}][parent_id]" value="{{ $row->parent_id }}">
                    <input type="hidden" class="menu-order-input" name="menu_items[{{ $row->id }}][menu_order]" value="{{ $row->menu_order }}">

                    <div class="menu-item-actions">
                        <a href="#" class="text-danger remove-menu-item" onclick="event.preventDefault(); deleteMenuItem({{ $row->id }})">Xóa bỏ</a>
                        <span>ID: {{ $row->id }}</span>
                    </div>
                </div>
            </div>

            <!-- Vùng chứa menu con đệ quy -->
            @include('menus::partials.menu_tree', ['items' => $row->children, 'folderUpload' => $folderUpload])
        </li>
    @endforeach
</ul>