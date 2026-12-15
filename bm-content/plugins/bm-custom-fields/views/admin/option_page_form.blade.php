@extends('admin::layouts.admin_layout')
@section('title', $group->title)

@section('content')
<div class="bm-admin-title">
    <h1>{{ $group->title }}</h1>
</div>

<div class="bm-admin-content">
    {!! bm_admin_notice() !!}

    @php
        // 1. Kiểm tra cấu hình Tab
        $hasTab = false;
        $tabClass = '';
        foreach ($fields as $field) {
            if (($field['type'] ?? '') === 'tab') {
                $hasTab = true;
                $tabClass = (isset($field['placement']) && $field['placement'] === 'left') ? 'is-vertical' : '';
                break;
            }
        }
    @endphp

    {{-- Route submit POST về đúng hành động save của slug hiện tại --}}
    <form action="{{ admin_url('bm-custom-fields/options/' . $slug) }}" method="POST" enctype="multipart/form-data">
        @csrf
        
        @if($hasTab)
            <div class="{{ $tabClass }}" data-tabs>
                
                {{-- --- BƯỚC A: NAVIGATION TABS --- --}}
                <div class="bm-tabs-wrapper">
                    <ul class="bm-tabs">
                        @php $isFirstTabItem = true; @endphp
                        @foreach ($fields as $field)
                            @if(($field['type'] ?? '') === 'tab')
                                @php $tabActive = $isFirstTabItem ? 'active' : ''; @endphp
                                <li class="bm-tab {{ $tabActive }}" data-tab-target="#tab-options-{{ $field['key'] }}">
                                    {{ $field['label'] }}
                                </li>
                                @php $isFirstTabItem = false; @endphp
                            @endif
                        @endforeach
                    </ul>
                </div>

                {{-- --- BƯỚC B: VÙNG CHỨA NỘI DUNG TABS --- --}}
                <div class="bm-tab-content">
        @endif

        {{-- ========================================================================= --}}
        {{-- BƯỚC C: VÒNG LẶP RENDER CÁC FIELD DẠNG PHẲNG (GIỐNG ADDMETAFIELD)          --}}
        {{-- ========================================================================= --}}
        @php
            $isTabOpen = false;
            $isFirstContent = true;
        @endphp

        @foreach($fields as $field)
            @php
                $key = $field['key'];
                $label = $field['label'] ?? '';
                $type = $field['type'] ?? 'text';
                $instructions = $field['instructions'] ?? ''; // Thêm dòng mô tả hướng dẫn nếu có
                $value = $currentData[$key] ?? ''; 
                
                $inputName = "fields[{$key}]";
                $inputId   = "field-{$key}";
                $folderUpload = get_folder_upload();
            @endphp

            {{-- GẶP THÈ TAB --}}
            @if($hasTab && $type === 'tab')
                @if($isTabOpen)
                    </div> {{-- Đóng phân đoạn tab nội dung trước đó --}}
                @endif
                
                @php $contentShow = $isFirstContent ? 'show fade-in' : ''; @endphp
                <div id="tab-options-{{ $key }}" data-tab-content class="{{ $contentShow }}">
                
                @php
                    $isTabOpen = true;
                    $isFirstContent = false;
                @endphp
                @continue
            @endif

            @if($hasTab && !$isTabOpen)
                <div id="tab-options-default" data-tab-content class="show">
                @php $isTabOpen = true; @endphp
            @endif


            {{-- BẮT ĐẦU PHÂN KHU HỘP PHẲNG CHO MỖI TRƯỜNG DỮ LIỆU (Giống hệt addMetaField) --}}
            <div class="bm-meta-box-field type-{{ $type }}" style="margin-bottom: 20px; padding: 15px; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px;">
                
                {{-- Khu vực Label & Chỉ dẫn của Field (Không render nhãn với dòng Tab/Repeater nếu muốn tuỳ biến tự do) --}}
                @if($type !== 'repeater')
                    <div class="bm-field-label" style="margin-bottom: 8px;">
                        <label for="{{ $inputId }}" style="font-weight: 600; display: block; color: #1d2327; font-size: 14px;">{{ $label }}</label>
                        @if($instructions)
                            <span class="bm-instructions" style="color: #646970; font-size: 12px; display: block; margin-top: 2px;">{!! $instructions !!}</span>
                        @endif
                    </div>
                @endif

                <div class="bm-field-input-render">
                    {{-- 1. Xử lý LOẠI TEXT --}}
                    @if($type === 'text')
                        <input type="text" name="{{ $inputName }}" id="{{ $inputId }}" class="bm-form-control regular-text" value="{{ $value }}" style="width: 100%; max-width: 100%;">

                    {{-- 2. Xử lý LOẠI TEXTAREA --}}
                    @elseif($type === 'textarea')
                        <textarea name="{{ $inputName }}" id="{{ $inputId }}" class="bm-form-control regular-text" rows="4" style="width: 100%; max-width: 100%;">{{ $value }}</textarea>

                    {{-- 3. Xử lý LOẠI EDITOR (WYSIWYG) --}}
                    @elseif($type === 'editor')
                        <textarea name="{{ $inputName }}" id="{{ $inputId }}" class="bm-form-control bm-editor" rows="6">{{ $value }}</textarea>

                    {{-- 4. Xử lý LOẠI SELECT --}}
                    @elseif($type === 'select')
                        <select name="{{ $inputName }}" id="{{ $inputId }}" class="bm-form-control" style="width: 100%; max-width: 350px;">
                            <option value="">-- Chọn --</option>
                            <option value="1" {{ $value == '1' ? 'selected' : '' }}>Option 1</option>
                            <option value="2" {{ $value == '2' ? 'selected' : '' }}>Option 2</option>
                        </select>

                    {{-- 5. Xử lý LOẠI LINK --}}
                    @elseif($type === 'link')
                        @php
                            $linkData = is_array($value) ? $value : (json_decode($value, true) ?: [
                                'title'  => '',
                                'url'    => '',
                                'target' => ''
                            ]);
                        @endphp
                        <div class="bm-field-link-inputs" style="display: flex; gap: 12px; flex-wrap: wrap;">
                            <div style="flex: 1; min-width: 180px;">
                                <small style="color: #666; display: block; margin-bottom: 2px;">Tiêu đề liên kết</small>
                                <input class="bm-form-control" type="text" name="{{ $inputName }}[title]" id="{{ $inputId }}-title" value="{{ $linkData['title'] ?? '' }}" placeholder="Ví dụ: Xem chi tiết" style="width:100%;">
                            </div>
                            <div style="flex: 2; min-width: 250px;">
                                <small style="color: #666; display: block; margin-bottom: 2px;">Đường dẫn (URL)</small>
                                <input class="bm-form-control" type="text" name="{{ $inputName }}[url]" id="{{ $inputId }}-url" value="{{ $linkData['url'] ?? '' }}" placeholder="https://..." style="width:100%;">
                            </div>
                            <div style="display: flex; align-items: flex-end; padding-bottom: 8px;">
                                <label style="display: flex; align-items: center; gap: 5px; cursor: pointer; user-select: none; font-size: 13px;">
                                    <input type="checkbox" name="{{ $inputName }}[target]" id="{{ $inputId }}-target" value="_blank" {{ ($linkData['target'] ?? '') === '_blank' ? 'checked' : '' }}>
                                    Mở tab mới
                                </label>
                            </div>
                        </div>

                    {{-- 6. Xử lý LOẠI IMAGE --}}
                    @elseif($type === 'image')
                        <div class="bm-image-uploader-wrapper">
                            {!! form_field_upload($inputName, $value, $folderUpload, $inputId) !!}
                        </div>

                    {{-- 7. Xử lý LOẠI REPEATER --}}
                    @elseif($type === 'repeater')
                        @php
                            $subFieldsConfig = $field['sub_fields'] ?? [];
                            $rows = is_string($value) ? (json_decode($value, true) ?: []) : (is_array($value) ? $value : []);
                        @endphp
                        
                        <div class="bm-acf-repeater-wrapper" data-key="{{ $key }}">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <div>
                                    <h4 style="margin: 0; color: #1d2327; font-size: 14px; font-weight: 600;">{{ $label }}</h4>
                                    @if($instructions)
                                        <span style="color: #646970; font-size: 12px;">{!! $instructions !!}</span>
                                    @endif
                                </div>
                            </div>
                            <table class="bm-repeater-table" style="width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #ccd0d4;">
                                <thead>
                                    <tr style="background: #f0f0f1; border-bottom: 1px solid #ccd0d4;">
                                        <th style="padding: 10px; width: 40px;">#</th>
                                        @foreach($subFieldsConfig as $subField)
                                            <th style="padding: 10px; text-align: left;">{{ $subField['label'] }}</th>
                                        @endforeach
                                        <th style="padding: 10px; width: 60px; text-align: center;">Xóa</th>
                                    </tr>
                                </thead>
                                <tbody class="repeater-rows-container">
                                    @foreach($rows as $rowIndex => $rowValue)
                                        <tr class="repeater-row" style="border-bottom: 1px solid #f0f0f1;">
                                            <td style="padding: 10px; text-align: center; color: #a7aaad; cursor: move;" class="row-number">{{ $rowIndex + 1 }}</td>
                                            @foreach($subFieldsConfig as $subField)
                                                @php 
                                                    $subKey = $subField['key']; 
                                                    $subType = $subField['type'] ?? 'text';
                                                    $cellValue = $rowValue[$subKey] ?? '';
                                                @endphp
                                                <td style="padding: 10px;">
                                                    @if($subType === 'textarea')
                                                        <textarea name="fields[{{ $key }}][{{ $rowIndex }}][{{ $subKey }}]" class="bm-form-control" rows="2" style="width:100%;">{{ $cellValue }}</textarea>
                                                    @else
                                                        <input type="text" name="fields[{{ $key }}][{{ $rowIndex }}][{{ $subKey }}]" value="{{ $cellValue }}" class="bm-form-control" style="width:100%;">
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td style="padding: 10px; text-align: center;">
                                                <button type="button" class="btn-delete-repeater-row" style="color: #b32d2e; background: none; border: none; cursor: pointer;">✕</button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <div style="margin-top: 10px; text-align: right;">
                                <button type="button" class="button button-secondary btn-add-repeater-row" data-key="{{ $key }}">+ Thêm hàng</button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach

        {{-- ========================================================================= --}}
        {{-- BƯỚC D: ĐÓNG CÁC THẺ PHÂN PHÒNG TAB NẾU CÓ                                 --}}
        {{-- ========================================================================= --}}
        @if($hasTab)
                @if($isTabOpen)
                    </div> {{-- Kết thúc thẻ div tab cuối cùng --}}
                @endif
                </div>
            </div>
        @endif

        <div class="bm-form-actions" style="margin-top: 20px;">
            <button type="submit" class="bm-btn-submit">
                Cập nhập
            </button>
        </div>
    </form>
</div>

{{-- 🌟 TEMPLATE JAVASCRIPT ĐỂ THÊM ĐỘNG HÀNG REPEATER --}}
@foreach($fields as $field)
    @if(($field['type'] ?? '') === 'repeater')
        <template id="tpl-repeater-{{ $field['key'] }}">
            <tr class="repeater-row" style="border-bottom: 1px solid #f0f0f1;">
                <td style="padding: 10px; text-align: center; color: #a7aaad;" class="row-number">__INDEX__</td>
                @foreach(($field['sub_fields'] ?? []) as $subField)
                    <td style="padding: 10px;">
                        @if(($subField['type'] ?? 'text') === 'textarea')
                            <textarea name="fields[{{ $field['key'] }}][__INDEX_ZERO__][{{ $subField['key'] }}]" class="bm-form-control" rows="2" style="width:100%;"></textarea>
                        @else
                            <input type="text" name="fields[{{ $field['key'] }}][__INDEX_ZERO__][{{ $subField['key'] }}]" class="bm-form-control" style="width:100%;">
                        @endif
                    </td>
                @endforeach
                <td style="padding: 10px; text-align: center;">
                    <button type="button" class="btn-delete-repeater-row" style="color: #b32d2e; background: none; border: none; cursor: pointer;">✕</button>
                </td>
            </tr>
        </template>
    @endif
@endforeach

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Thêm hàng mới cho Repeater
    document.querySelectorAll('.btn-add-repeater-row').forEach(button => {
        button.addEventListener('click', function() {
            const key = this.getAttribute('data-key');
            const container = this.closest('.bm-acf-repeater-wrapper').querySelector('.repeater-rows-container');
            const template = document.getElementById('tpl-repeater-' + key).innerHTML;
            
            const currentRows = container.querySelectorAll('.repeater-row').length;
            
            let html = template.replace(/__INDEX__/g, currentRows + 1)
                               .replace(/__INDEX_ZERO__/g, currentRows);
            
            let tempDiv = document.createElement('tbody');
            tempDiv.innerHTML = html.trim();
            container.appendChild(tempDiv.firstChild);
        });
    });

    // Xóa hàng Repeater
    document.querySelectorAll('.bm-acf-repeater-wrapper').forEach(wrapper => {
        wrapper.addEventListener('click', function(e) {
            if (e.target.classList.contains('btn-delete-repeater-row')) {
                if (confirm('Bạn chắc chắn muốn xóa hàng này?')) {
                    const row = e.target.closest('.repeater-row');
                    const container = row.closest('.repeater-rows-container');
                    row.remove();
                    
                    container.querySelectorAll('.repeater-row').forEach((r, idx) => {
                        r.querySelector('.row-number').textContent = idx + 1;
                    });
                }
            }
        });
    });
});
</script>
@endsection