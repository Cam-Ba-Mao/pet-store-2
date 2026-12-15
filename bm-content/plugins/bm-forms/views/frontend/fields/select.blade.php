@php
    $name = $field['name'] ?? '';
    $label = $field['label'] ?? ucfirst($name);
    $type = $field['type'] ?? 'text';
    $required = !empty($field['required']) ? 'required' : '';
    $placeholder = $field['placeholder'] ?? '';
    $maxlength = !empty($field['maxlength']) ? 'maxlength="' . (int)$field['maxlength'] . '"' : '';
    // Convert options string to array
    $rawOptions = $field['options'] ?? '';
    $options = preg_split('/\r\n|\r|\n/', trim($rawOptions));

    // Build class cho div
    $fieldClasses = 'bm-field field-select';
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
    <label for="{{ $field_id }}" class="bm-field-label">
        {{ $label }} {!! $required ? '<span class="bm-required-label">*</span>' : '' !!}
    </label>
    <select name="{{ $name }}" id="{{ $field_id }}" class="bm-form-control" {{ $required }}>
        @if ($placeholder)
        <option class="select-placeholder" value="" disabled selected>--- {{ $placeholder }} ---</option>
        @endif
        @foreach ($options as $i => $option)
            @php
                // Tách value|label
                if (strpos($option, '|') !== false) {
                    [$optValue, $optLabel] = explode('|', $option, 2);
                } else {
                    $optValue = $option;
                    $optLabel = $option;
                }

                $sid = $field_id . '_s' . $i;
            @endphp
            <option id="{{ $sid }}" value="{{ trim($optValue) }}">{{ trim($optLabel) }}</option>
        @endforeach
    </select>
    @if (!empty($field['description']))
    <div class="bm-description">{{ $field['description'] }}</div>
    @endif
    <span class="invalid-message" style="display:none"></span>
</div>
