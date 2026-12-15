@php
    $name = $field['name'] ?? '';
    $label = $field['label'] ?? ucfirst($name);
    $type = $field['type'] ?? 'text';
    $required = !empty($field['required']) ? 'required' : '';
    $placeholder = $field['placeholder'] ?? '';
    $maxlength = !empty($field['maxlength']) ? 'maxlength="' . (int)$field['maxlength'] . '"' : '';
    // Build class cho div
    $fieldClasses = 'bm-field field-checkbox';
    $fieldClasses .= !empty($field['inline']) ? ' style-inline' : '';
    $otherAttrs = '';

    if (!empty($field['attrs']) && is_array($field['attrs'])) {
        foreach ($field['attrs'] as $k => $v) {
            if ($k === 'class') {
                $fieldClasses .= ' ' . e($v); // append class
            } else {
                $otherAttrs .= $k . '="' . e($v) . '" ';
            }
        }
    }
@endphp
<div class="{{ $fieldClasses }}" {!! $otherAttrs !!}>
    <div class="bm-field-label">
        {{ $label }} {!! $required ? '<span class="bm-required-label">*</span>' : '' !!}
    </div>
    @php
        $hasImageOption = false;
        foreach ($field['options'] as $option) {
            if (is_array($option) && !empty($option['image'])) {
                $hasImageOption = true;
                break;
            }
        }
    @endphp
    <ul class="{{ $hasImageOption ? 'bmform-image-choices' : '' }}">
        @foreach ($field['options'] as $i => $option)
            @php
                // Case 1: option dạng array (mới)
                if (is_array($option)) {
                    $optValue = $option['value'] ?? '';
                    $optLabel = $option['label'] ?? $optValue;
                    $optImage = $option['image'] ?? '';
                } else {
                    // Case 2: option dạng string (cũ value|label)
                    if (strpos($option, '|') !== false) {
                        [$optValue, $optLabel] = explode('|', $option, 2);
                    } else {
                        $optValue = $option;
                        $optLabel = $option;
                    }
                    $optImage = '';
                }

                $cid = $field_id . '_c' . $i;
            @endphp

            <li class="{{ $optImage ? 'bmform-image-choices__item' : '' }}">
                <input type="checkbox"
                    name="{{ $name }}[]"
                    id="{{ $cid }}"
                    value="{{ trim($optValue) }}"
                    {{ $required }}>

                <label class="bm-field-label-inline" for="{{ $cid }}">
                    @if($optImage)
                        <img src="{{ upload_url($optImage) }}" alt="{{ $optLabel }}">
                    @endif
                    <span>{{ trim($optLabel) }}</span>
                </label>
            </li>
        @endforeach
    </ul>
    @if (!empty($field['description']))
    <div class="bm-description">{{ $field['description'] }}</div>
    @endif
    <span class="invalid-message" style="display:none"></span>
</div>