@php
    /*
     Expected variables when including:
     - $field (array) : dữ liệu field (có thể rỗng)
     - $index (int|string) : index của field (nếu is_child==true thì là childIndex)
     - $is_child (bool) : nếu true => đang render field con
     - $parent (int|string) : index của field layout (bắt buộc khi is_child)
     - $col (int|string) : cột trong layout (bắt buộc khi is_child)
    */

    $field = $field ?? [];
    $is_child = !empty($is_child);
    $parent = $parent ?? null;
    $col = $col ?? null;

    // prefix để tạo tên input: có thể là "fields[3]" hoặc "fields[2][columns][1][0]"
    if ($is_child) {
        // Nếu $index có thể là số hoặc chuỗi, vẫn ok
        $prefix = "fields[{$parent}][columns][{$col}][{$index}]";
        $cardTitle = 'Child Field';
    } else {
        $prefix = "fields[{$index}]";
        $cardTitle = 'Field #' . (is_numeric($index) ? ($index + 1) : $index);
    }

    $type = $field['type'] ?? '';
@endphp

<div class="field-card {{ $is_child ? 'child-field-card' : '' }}" data-index="{{ $index }}" data-type="{{ $type }}">
    <div class="card-header">
        <strong>{{ $cardTitle }}</strong>

        <div class="card-header__group-btn">
            @if(!$is_child)
                <button type="button" class="bm-btn move-row" tooltip="Kéo thả để sắp xếp Field">
                    <i class="fa fa-arrows-alt"></i>
                </button>
            @endif

            <button type="button" class="remove-field" tooltip="{{ $is_child ? 'Remove child field' : 'Remove field' }}">
                ✖
            </button>
        </div>
    </div>

    <div class="card-body">
        <div class="bm-field-container">
            {{-- Tên field --}}
            <div class="bm-form-field">
                <label class="bm-field-label">Tên field</label>
                <input type="text"
                    name="{{ $prefix }}[name]"
                    class="bm-form-control"
                    value="{{ $field['name'] ?? '' }}"
                    placeholder="Tên Field là name nếu không nhập sẽ lấy theo Label">
            </div>

            {{-- Label --}}
            <div class="bm-form-field">
                <label class="bm-field-label">Label</label>
                <input type="text"
                    name="{{ $prefix }}[label]"
                    class="bm-form-control"
                    value="{{ $field['label'] ?? '' }}"
                    placeholder="Nhãn hiển thị">
            </div>

            {{-- Loại hiển thị (disabled) --}}
            <div class="bm-form-field">
                <label class="bm-field-label">Loại Field</label>
                <input type="text" value="{{ $type }}" class="bm-form-control" disabled>
                <input type="hidden" name="{{ $prefix }}[type]" value="{{ $type }}">
            </div>

            {{-- Custom attributes / help text --}}
            <div class="bm-form-field">
                <label class="bm-field-label">Description (mô tả ngắn)</label>
                <textarea class="bm-form-control" name="{{ $prefix }}[description]" rows="3">{{ $field['description'] ?? '' }}</textarea>
            </div>

            {{-- Required (hầu hết type) --}}
            @if(!in_array($type, ['html','layout']))
                <div class="bm-form-field">
                    <label class="bm-field-label">Bắt buộc</label>
                    <input type="checkbox"
                        name="{{ $prefix }}[required]"
                        value="1"
                        {{ !empty($field['required']) ? 'checked' : '' }}>
                </div>
            @endif

            {{-- HTML FIELD --}}
            @if($type === 'html')
                <div class="bm-form-field">
                    <label class="bm-field-label">HTML Content</label>
                    <textarea name="{{ $prefix }}[html]" class="bm-form-control" rows="6">{{ $field['html'] ?? '' }}</textarea>
                </div>
            @endif

            {{-- INPUT HIDDEN --}}
            @if($type === 'input-hidden')
                <div class="bm-form-field">
                    <label class="bm-field-label">Giá trị mặc định</label>
                    <input type="text" name="{{ $prefix }}[default]" class="bm-form-control" value="{{ $field['default'] ?? '' }}">
                </div>
            @endif

            {{-- FILE UPLOAD --}}
            @if($type === 'file-upload')
                <div class="bm-form-field">
                    <label class="bm-field-label">Phần mở rộng tệp được phép (VD: .jpg,.png,.pdf)</label>
                    <input type="text" name="{{ $prefix }}[allowed_file_extensions]" class="bm-form-control" value="{{ $field['allowed_file_extensions'] ?? '.jpg,.png' }}">
                </div>

                <div class="bm-form-field">
                    <label class="bm-field-label">Kích thước tệp tối đa (MB)</label>
                    <input type="number" min="0" step="1" name="{{ $prefix }}[max_file_size]" class="bm-form-control" value="{{ $field['max_file_size'] ?? '5' }}">
                </div>

                <div class="bm-form-field">
                    <label class="bm-field-label">Số lượng tệp tối đa</label>
                    <input type="number" min="1" step="1" name="{{ $prefix }}[max_file_upload]" class="bm-form-control" value="{{ $field['max_file_upload'] ?? '1' }}">
                </div>
            @endif

            {{-- LAYOUT (columns) --}}
            @if($type === 'layout')
                <div class="bm-form-field layout-wrapper">
                    <label class="bm-field-label">Layout Columns</label>
                    <div class="layout-columns">
                        @php
                            // columns data có thể lưu dưới dạng array keyed by column number
                            $columns = $field['columns'] ?? [];
                            // mặc định 2 cột; nếu muốn linh hoạt có thể thêm setting để set số cột
                            $numCols = $field['num_columns'] ?? 2;
                        @endphp

                        @for($c = 1; $c <= $numCols; $c++)
                            <div class="layout-col drop-zone" data-col="{{ $c }}">
                                {{-- nếu có field con ở cột này thì render --}}
                                @if(!empty($columns[$c]) && is_array($columns[$c]))
                                    @foreach($columns[$c] as $childIndex => $childField)
                                        @include('bm-forms::admin.component._field-card', [
                                            'field' => $childField,
                                            'index' => $childIndex,
                                            'is_child' => true,
                                            'parent' => $index,
                                            'col' => $c
                                        ])
                                    @endforeach
                                @endif
                            </div>
                        @endfor
                    </div>
                </div>
            @endif

            {{-- SELECT / RADIO / CHECKBOX options (1 dòng = 1 option) --}}
            @if(in_array($type, ['select']))
                <div class="bm-form-field options-box">
                    <label class="bm-field-label">Options (1 dòng / option)</label>
                    <textarea name="{{ $prefix }}[options]" class="bm-form-control" rows="4">{{ $field['options'] ?? '' }}</textarea>
                    <small class="form-text">Format: value|label (mỗi option 1 dòng). Nếu chỉ gõ 1 từ thì dùng làm both value+label.</small>
                </div>
            @endif

            {{-- Column layout cho radio/checkbox --}}
            @if(in_array($type, ['radio','checkbox']))
                <div class="bm-form-field options-with-image">
                    <label class="bm-field-label">Options</label>

                    @php
                        $options = $field['options'] ?? [];
                    @endphp

                    <div class="options-list" data-index-counter="{{ count($options) }}">
                        @php
                            $options = $field['options'] ?? [];
                        @endphp

                        @foreach($options as $optIndex => $opt)
                            <div class="option-row" data-index="{{ $optIndex }}">
                                <button type="button" class="bm-btn option-row__move">
                                    <i class="fa fa-arrows-alt"></i>
                                </button>
                                <div class="option-row__cols">
                                    <input type="text"
                                        class="bm-form-control"
                                        placeholder="Value"
                                        name="{{ $prefix }}[options][{{ $optIndex }}][value]"
                                        value="{{ $opt['value'] ?? '' }}">

                                    <input type="text"
                                        class="bm-form-control"
                                        placeholder="Label"
                                        name="{{ $prefix }}[options][{{ $optIndex }}][label]"
                                        value="{{ $opt['label'] ?? '' }}">
                                </div>

                                {{-- Upload image --}}
                                {{ form_field_upload(
                                    $prefix . "[options][$optIndex][image]",
                                    $opt['image'] ?? '',
                                    'form-option-images'
                                ); }}

                                <button type="button" class="remove-option">✖</button>
                            </div>
                        @endforeach
                    </div>
                    <div class="option-template hide">
                        <div class="option-row" data-index="__INDEX__">
                            <button type="button" class="bm-btn option-row__move">
                                <i class="fa fa-arrows-alt"></i>
                            </button>
                            <div class="option-row__cols">
                                <input type="text"
                                    class="bm-form-control"
                                    name="__PREFIX__[options][__INDEX__][value]"
                                    placeholder="Value">

                                <input type="text"
                                    class="bm-form-control"
                                    name="__PREFIX__[options][__INDEX__][label]"
                                    placeholder="Label">
                            </div>

                            {{-- DÙNG CHUNG _upload_img --}}
                            {{ form_field_upload(
                                '__PREFIX__[options][__INDEX__][image]',
                                '',
                                'form-option-images'
                            ) }}

                            <button type="button" class="remove-option">✖</button>
                        </div>
                    </div>

                    <button type="button" class="bm-btn add-option">
                        + Add option
                    </button>

                    <small class="form-text">
                        Mỗi option có Value, Label và hình ảnh (tuỳ chọn)
                    </small>
                </div>
                <div class="bm-form-field">
                    <label class="bm-field-label">Inline</label>
                    <input type="checkbox"
                        name="{{ $prefix }}[inline]"
                        value="1"
                        {{ ($field['inline'] ?? 0) == 1 ? 'checked' : '' }}>
                </div>
            @endif


            {{-- DATE field: enable_time --}}
            @if($type === 'date')
                <div class="bm-form-field">
                    <label class="bm-field-label">Enable Time</label>
                    <input type="checkbox"
                        name="{{ $prefix }}[enable_time]"
                        value="1"
                        {{ ($field['enable_time'] ?? 0) == 1 ? 'checked' : '' }}>
                </div>
            @endif

            {{-- URL specific settings (nếu cần) --}}
            @if($type === 'url')
                <div class="bm-form-field">
                    <label class="bm-field-label">Open in new tab?</label>
                    <input type="checkbox" name="{{ $prefix }}[target_blank]" value="1" {{ !empty($field['target_blank']) ? 'checked' : '' }}>
                </div>
            @endif

            {{-- Placeholder cho các loại phù hợp --}}
            @if(!in_array($type, ['radio','checkbox','html','layout','file-upload','input-hidden']))
                <div class="bm-form-field">
                    <label class="bm-field-label">Placeholder</label>
                    <input type="text"
                        name="{{ $prefix }}[placeholder]"
                        class="bm-form-control"
                        value="{{ $field['placeholder'] ?? '' }}">
                </div>
            @endif

            {{-- Maxlength (ẩn cho file-upload, layout, html, hidden, url, date, select, radio, checkbox, signature) --}}
            @if(!in_array($type, ['file-upload','layout','html','input-hidden','url','date','select','radio','checkbox','signature']))
                <div class="bm-form-field">
                    <label class="bm-field-label">Maxlength</label>
                    <input type="number" name="{{ $prefix }}[maxlength]" class="bm-form-control" min="1" value="{{ $field['maxlength'] ?? '' }}">
                </div>
            @endif

            {{-- Meta (ví dụ data-attribute) --}}
            <div class="bm-form-field">
                <label class="bm-field-label">Custom attrs JSON (tùy chọn)</label>
                <input type="text" name="{{ $prefix }}[attrs]" class="bm-form-control" value="{{ is_array($field['attrs'] ?? null)
                    ? json_encode($field['attrs'], JSON_UNESCAPED_UNICODE)
                    : ($field['attrs'] ?? '') }}">
                <small class="form-text">Ví dụ: {"class":"my-input","data-x":"1"}</small>
            </div>
        </div>
    </div> {{-- .card-body --}}
</div> {{-- .field-card --}}
