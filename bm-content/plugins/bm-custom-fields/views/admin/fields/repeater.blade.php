@php
    $subFields = $field['sub_fields'] ?? [];
    $items = (array) $value;
    // Nếu chưa có dữ liệu, tự tạo 1 mảng trống để hiển thị ít nhất 1 dòng mặc định
    if (empty($items)) {
        $items = [[]];
    }
@endphp
<div class="bm-field-repeater" data-key="{{ $field['key'] }}">
    <div class="bm-field-repeater__label">{{ $field['label'] }}</div>
    <div class="bm-field-repeater__items">
        @foreach ($items as $i => $item)
            <div class="bm-field-repeater-item" data-field-name="{{ $field['key'] }}">
                <div class="bm-field-repeater-field">
                    <div class="bm-field-container">
                        @foreach ($subFields as $sub)
                            @php
                                $subType = $sub['type'] ?? 'text';
                                $subKey = $sub['key'];
                                $subValue = $item[$subKey] ?? '';
                                // Thiết lập cấu trúc tên lưu trữ đa cấp: fields[template][repeater_key][index][sub_field_key]
                                $subName = "{$inputName}[{$i}][{$subKey}]";
                                // Tạo ID sạch, loại bỏ các ký tự đặc biệt gây lỗi JS như [, ], -
                                // Ví dụ: fields_home_banner_slider_0_image
                                $cleanTemplateSlug = str_replace(['[', ']', '-'], '_', $templateSlug);
                                $subId = "fields_{$cleanTemplateSlug}_{$field['key']}_{$i}_{$subKey}";
                            @endphp

                            <div class="bm-form-field">
                                <label class="bm-field-label" for="{{ $subId }}">{{ $sub['label'] }}</label>
                                @if($subType === 'image')
                                    {{-- Truyền thêm $subId làm tham số thứ 3 --}}
                                    {!! form_field_upload($subName, $subValue, '', $subId) !!}
                                @elseif($subType === 'textarea')
                                    <textarea class="bm-form-control" id="{{ $subId }}" name="{{ $subName }}" cols="40" rows="3">{{ $subValue }}</textarea>
                                @elseif($subType === 'editor')
                                    {{-- Trường hợp dành riêng cho Editor ngắn nằm trong repeater --}}
                                    <div class="bm-form-field">
                                        <textarea class="bm-form-control editor-{{ $sub['editor_mode'] }}" id="{{ $subId }}" name="{{ $subName }}" cols="40" rows="3">{{ $subValue }}</textarea>
                                    </div>
                                @else
                                    <input class="bm-form-control" type="text" name="{{ $subName }}" id="{{ $subId }}" value="{{ $subType === 'text' && str_contains($subKey, 'url') ? full_url($subValue) : $subValue }}">
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="bm-field-repeater-actions">
                    <button type="button" class="bm-btn move-row">
                        <i class="fa fa-arrows-alt"></i>
                    </button>
                    <button type="button" class="bm-btn copy-row" tooltip="Copy row">
                        <i class="fa-regular fa-copy"></i>
                    </button>
                    <button type="button" class="bm-btn add-row" tooltip="Add row">
                        <i class="fa-solid fa-circle-plus"></i>
                    </button>
                    <button type="button" class="bm-btn remove-row" tooltip="Remove row">
                        <i class="fa-solid fa-circle-minus"></i>
                    </button>
                </div>
            </div>
        @endforeach
    </div>
    <div class="bm-field-repeater-submit">
        <button type="button" class="bm-btn add-item">Add Item</button>
    </div>
</div>