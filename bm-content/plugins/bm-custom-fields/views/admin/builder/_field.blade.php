@php
    use BmContent\Plugins\BmCustomFields\Classes\Fields;

    // $path dạng fields.0 hoặc fields.0.sub_fields.1
    $name = preg_replace('/\.(\w+)/', '[$1]', $path);
    $uid = 'acf-' . str_replace('.', '-', $path);
    $types = $isSub ? array_intersect_key(Fields::TYPES, array_flip(Fields::SUB_TYPES)) : Fields::TYPES;
    $type = isset($types[$field['type'] ?? '']) ? $field['type'] : 'text';
    $source = $field['post_type'] ?? 'custom';
    $conditions = Fields::conditions($field['conditions'] ?? null);
    $hasError = $field && isset($errors) && $errors->has("$path.*");

    // Phần chỉ dành cho vài loại trường: loại khác thì ẩn, và disabled nên không gửi lên
    $zone = fn (array $for) => 'data-zone="' . implode(' ', $for) . '"' . (in_array($type, $for, true) ? '' : ' hidden disabled');
@endphp
<li class="bm-accordion-item acf-field {{ $hasError ? 'expanded has-error' : '' }}">
    <div class="bm-accordion-header acf-grid">
        <span class="acf-field__order"><i class="fa-solid fa-grip-vertical" title="Kéo để đổi thứ tự"></i></span>
        <span class="icon {{ $hasError ? 'angle-up' : 'angle-down' }}"></span>
        <div class="acf-field__label">
            <strong data-show="label">{{ ($field['label'] ?? '') ?: '(chưa có nhãn)' }}</strong>
            <div class="acf-field__actions">
                <button type="button" data-action="edit">Sửa</button>
                <button type="button" data-action="duplicate">Nhân đôi</button>
                <button type="button" data-action="delete">Xóa</button>
            </div>
        </div>
        <span class="acf-field__name" data-show="key">{{ $field['key'] ?? '' }}</span>
        <span class="acf-field__type"><i class="fa-solid {{ Fields::ICONS[$type] }}"></i><span data-show="type">{{ $types[$type] }}</span></span>
    </div>

    <div class="bm-accordion-content {{ $hasError ? 'show' : '' }}">
        <div class="acf-tabs" data-tabs>
            <ul class="bm-tabs">
                <li class="bm-tab active" data-tab="general" data-tab-target="#{{ $uid }}-general">Chung</li>
                <li class="bm-tab" data-tab-target="#{{ $uid }}-validation" {!! $zone(Fields::SETTINGS['required']) !!}>Kiểm tra</li>
                <li class="bm-tab" data-tab-target="#{{ $uid }}-presentation" {!! $zone(Fields::SETTINGS['instructions']) !!}>Trình bày</li>
                <li class="bm-tab" data-tab-target="#{{ $uid }}-conditions" {!! $zone(Fields::SETTINGS['instructions']) !!}>Điều kiện hiển thị</li>
            </ul>
            <div class="bm-tab-content">
                <div id="{{ $uid }}-general" data-tab-content class="show fade-in">
                    <div class="acf-setting">
                        <span class="acf-setting__label">Loại trường</span>
                        <div class="acf-setting__type">
                            <i class="fa-solid {{ Fields::ICONS[$type] }}"></i>
                            <select data-bm-select-init="1" name="{{ $name }}[type]" class="acf-input" data-input="type" aria-label="Loại trường">
                                @foreach ($types as $value => $label)
                                <option value="{{ $value }}" data-icon="{{ Fields::ICONS[$value] }}" {{ $type === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="acf-btn is-primary" data-action="browse"><i class="fa-solid fa-table-cells"></i> Xem các loại</button>
                        </div>
                    </div>
                    <label class="acf-setting">
                        <span class="acf-setting__label">Nhãn trường</span>
                        <input type="text" name="{{ $name }}[label]" value="{{ $field['label'] ?? '' }}" class="acf-input" data-input="label" required maxlength="255">
                        <p>Tên hiện ra ở trang nhập nội dung</p>
                    </label>
                    <label class="acf-setting">
                        <span class="acf-setting__label">Tên trường</span>
                        <input type="text" name="{{ $name }}[key]" value="{{ $field['key'] ?? '' }}" class="acf-input" data-input="key" required maxlength="255" pattern="[A-Za-z0-9_\-]+" title="Chỉ dùng chữ không dấu, số, dấu _ và -">
                        <p>Viết liền không dấu, dùng được dấu _ và -. Đây là tên dùng trong code.</p>
                    </label>
                    <fieldset {!! $zone(['select']) !!}>
                        <label class="acf-setting">
                            <span class="acf-setting__label">Nguồn dữ liệu</span>
                            <select data-bm-select-init="1" name="{{ $name }}[post_type]" class="acf-input" data-input="source">
                                @foreach ($sources as $value => $label)
                                <option value="{{ $value }}" {{ $source === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="acf-setting" data-choices {{ $source === 'custom' ? '' : 'hidden' }}>
                            <span class="acf-setting__label">Các lựa chọn</span>
                            <textarea name="{{ $name }}[choices]" class="acf-input" rows="5" placeholder="do : Màu đỏ&#10;xanh : Màu xanh">{{ $field['choices'] ?? '' }}</textarea>
                            <p>Mỗi dòng một lựa chọn, viết dạng <code>giá_trị : Nhãn</code> hoặc chỉ ghi nhãn</p>
                        </label>
                        <label class="acf-setting">
                            <span class="acf-setting__label">Cho phép chọn</span>
                            <select data-bm-select-init="1" name="{{ $name }}[multiple]" class="acf-input">
                                <option value="1">Nhiều mục</option>
                                <option value="0" {{ Fields::isMultiple($field) ? '' : 'selected' }}>Chỉ một mục</option>
                            </select>
                        </label>
                    </fieldset>
                    <fieldset {!! $zone(['text', 'textarea', 'number', 'select']) !!}>
                        <label class="acf-setting">
                            <span class="acf-setting__label">Giá trị mặc định</span>
                            <input type="text" name="{{ $name }}[default]" value="{{ $field['default'] ?? '' }}" class="acf-input">
                            <p>Điền sẵn khi nội dung chưa được lưu lần nào</p>
                        </label>
                    </fieldset>
                    <fieldset {!! $zone(['toggle']) !!}>
                        <div class="acf-setting">
                            <span class="acf-setting__label">Mặc định bật</span>
                            <label class="switch"><input type="checkbox" name="{{ $name }}[default]" value="1" {{ !empty($field['default']) ? 'checked' : '' }}><span class="slider round"></span></label>
                        </div>
                    </fieldset>
                    <fieldset {!! $zone(['tab']) !!}>
                        <label class="acf-setting">
                            <span class="acf-setting__label">Vị trí thẻ</span>
                            <select data-bm-select-init="1" name="{{ $name }}[placement]" class="acf-input">
                                <option value="top">Trên (Top)</option>
                                <option value="left" {{ ($field['placement'] ?? 'top') === 'left' ? 'selected' : '' }}>Bên trái (Left)</option>
                            </select>
                            <p>Lấy theo thẻ đầu tiên của nhóm</p>
                        </label>
                    </fieldset>
                </div>

                <div id="{{ $uid }}-validation" data-tab-content>
                    <fieldset {!! $zone(Fields::SETTINGS['required']) !!}>
                        <div class="acf-setting">
                            <span class="acf-setting__label">Bắt buộc nhập</span>
                            <label class="switch"><input type="checkbox" name="{{ $name }}[required]" value="1" {{ !empty($field['required']) ? 'checked' : '' }}><span class="slider round"></span></label>
                        </div>
                    </fieldset>
                    <fieldset {!! $zone(['number']) !!}>
                        <label class="acf-setting">
                            <span class="acf-setting__label">Giá trị nhỏ nhất</span>
                            <input type="number" step="any" name="{{ $name }}[min]" value="{{ $field['min'] ?? '' }}" class="acf-input">
                        </label>
                        <label class="acf-setting">
                            <span class="acf-setting__label">Giá trị lớn nhất</span>
                            <input type="number" step="any" name="{{ $name }}[max]" value="{{ $field['max'] ?? '' }}" class="acf-input">
                        </label>
                    </fieldset>
                </div>

                <div id="{{ $uid }}-presentation" data-tab-content>
                    <fieldset {!! $zone(Fields::SETTINGS['instructions']) !!}>
                        <label class="acf-setting">
                            <span class="acf-setting__label">Hướng dẫn</span>
                            <textarea name="{{ $name }}[instructions]" class="acf-input" rows="3" maxlength="255">{{ $field['instructions'] ?? '' }}</textarea>
                            <p>Dòng chữ nhỏ hiện dưới ô nhập</p>
                        </label>
                    </fieldset>
                    <fieldset {!! $zone(['editor']) !!}>
                        <label class="acf-setting">
                            <span class="acf-setting__label">Thanh công cụ</span>
                            <select data-bm-select-init="1" name="{{ $name }}[editor_mode]" class="acf-input">
                                <option value="full">Đầy đủ (Full)</option>
                                <option value="short" {{ ($field['editor_mode'] ?? ($isSub && !$field ? 'full' : 'short')) === 'short' ? 'selected' : '' }}>Rút gọn (Short)</option>
                            </select>
                        </label>
                    </fieldset>
                </div>

                <div id="{{ $uid }}-conditions" data-tab-content>
                    <fieldset {!! $zone(Fields::SETTINGS['instructions']) !!}>
                        <div class="acf-setting">
                            <span class="acf-setting__label">Chỉ hiện khi thỏa điều kiện</span>
                            <label class="switch"><input type="checkbox" data-input="conditional" {{ $conditions ? 'checked' : '' }}><span class="slider round"></span></label>
                        </div>
                        <fieldset class="acf-setting acf-conditions" data-name="{{ $name }}[conditions]" {{ $conditions ? '' : 'hidden disabled' }}>
                            <span class="acf-setting__label">Hiện trường này nếu</span>
                            @foreach ($conditions as $g => $rules)
                            <div class="acf-conditions__group" data-index="{{ $g }}">
                                @foreach ($rules as $r => $rule)
                                @include('bm-custom-fields::admin.builder._rule', ['ruleName' => "{$name}[conditions][$g][$r]", 'rule' => $rule])
                                @endforeach
                            </div>
                            @endforeach
                            <button type="button" class="acf-btn" data-action="add-group">Thêm nhóm điều kiện</button>
                            <p>Mọi điều kiện trong một nhóm phải cùng đúng. Có nhiều nhóm thì chỉ cần một nhóm đúng.</p>
                        </fieldset>
                    </fieldset>
                </div>
            </div>
        </div>

        @unless ($isSub)
        {{-- Đứng ngoài data-tabs, vì mỗi trường con lại có tab riêng. CSS chỉ hiện khi đang ở tab Chung --}}
        <fieldset class="acf-setting acf-sub-fields" {!! $zone(['repeater']) !!}>
            <span class="acf-setting__label">Các trường con</span>
            @include('bm-custom-fields::admin.builder._list', ['list' => $field['sub_fields'] ?? [], 'path' => "$path.sub_fields", 'isSub' => true])
        </fieldset>
        @endunless

        <div class="acf-field__close"><button type="button" class="acf-btn" data-action="close">Đóng trường</button></div>
    </div>
</li>
