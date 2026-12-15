@php
    $name = $field['name'] ?? '';
    $label = $field['label'] ?? ucfirst($name);
    $type = $field['type'] ?? 'text';
    $required = !empty($field['required']) ? 'required' : '';
    $placeholder = $field['placeholder'] ?? '';
    $maxlength = !empty($field['maxlength']) ? 'maxlength="' . (int)$field['maxlength'] . '"' : '';
@endphp

<div class="bm-field field-html">
    <div class="field-html__container">
        {!! $field['html'] !!}
    </div>
</div>