@php
    $name = $field['name'] ?? '';
    $label = $field['label'] ?? ucfirst($name);
    $type = $field['type'] ?? 'text';
    $required = !empty($field['required']) ? 'required' : '';
    $placeholder = $field['placeholder'] ?? '';
    $maxlength = !empty($field['maxlength']) ? 'maxlength="' . (int)$field['maxlength'] . '"' : '';
@endphp

<div class="bm-field field-hidden">
    <input
        type="hidden"
        name="{{ $name }}"
        id="{{ $field_id }}"
        class="bm-form-control" 
        value="{{ $field['default'] ?? '' }}"
    >
</div>