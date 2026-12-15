@php
    $name = !empty($field['name']) ? $field['name'] : $field_id;
    $label = $field['label'] ?? ucfirst($name);
    $type = $field['type'] ?? 'text';
    $required = !empty($field['required']) ? 'required' : '';
    $placeholder = $field['placeholder'] ?? '';
    $maxlength = !empty($field['maxlength']) ? 'maxlength="' . (int)$field['maxlength'] . '"' : '';
    // Build class cho div
    $fieldClasses = 'bm-field field-text';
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
    <input
        type="text"
        name="{{ $name }}"
        id="{{ $field_id }}"
        class="bm-form-control"
        placeholder="{{ $placeholder }}"
        {!! $required !!}
        {!! $maxlength !!}
    />

    @if (!empty($field['description']))
    <div class="bm-description">{{ $field['description'] }}</div>
    @endif
    <span class="invalid-message" style="display:none"></span>
</div>