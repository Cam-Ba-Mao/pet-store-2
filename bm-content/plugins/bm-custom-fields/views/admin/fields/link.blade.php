@php
    // Đảm bảo $value luôn là một mảng để tránh lỗi truy cập key
    $linkData = is_array($value) ? $value : [
        'title'  => '',
        'url'    => '',
        'target' => ''
    ];
@endphp

<div class="bm-form-field bm-field-link-group">
    <label class="bm-field-label">{{ $field['label'] }}</label>
    
    <div class="bm-field-link-inputs" style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 5px;">
        <div style="flex: 1; min-width: 200px;">
            <small style="color: #666; display: block; margin-bottom: 2px;">Tiêu đề liên kết</small>
            <input class="bm-form-control" 
                   type="text" 
                   name="{{ $inputName }}[title]" 
                   id="{{ $inputId }}_title" 
                   value="{{ $linkData['title'] ?? '' }}" 
                   placeholder="Ví dụ: Xem thêm...">
        </div>

        <div style="flex: 2; min-width: 300px;">
            <small style="color: #666; display: block; margin-bottom: 2px;">Đường dẫn (URL)</small>
            <input class="bm-form-control" 
                   type="text" 
                   name="{{ $inputName }}[url]" 
                   id="{{ $inputId }}_url" 
                   value="{{ $linkData['url'] ?? '' }}" 
                   placeholder="https://...">
        </div>

        <div style="display: flex; align-items: flex-end; padding-bottom: 8px;">
            <label style="display: flex; align-items: center; gap: 5px; cursor: pointer; user-select: none;">
                <input type="checkbox" 
                       name="{{ $inputName }}[target]" 
                       id="{{ $inputId }}_target" 
                       value="_blank" 
                       {{ ($linkData['target'] ?? '') === '_blank' ? 'checked' : '' }}>
                <span style="font-size: 13px;">Mở tab mới</span>
            </label>
        </div>
    </div>
    
    @if(!empty($field['instructions']))
        <p class="bm-field-description" style="margin-top: 4px; color: #888; font-size: 12px; font-style: italic;">
            {{ $field['instructions'] }}
        </p>
    @endif
</div>