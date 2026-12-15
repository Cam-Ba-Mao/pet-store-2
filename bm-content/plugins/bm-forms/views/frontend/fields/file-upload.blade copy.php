@php
    $name = !empty($field['name']) ? $field['name'] : $field_id;
    $label = $field['label'] ?? ucfirst($name);
    $type = $field['type'] ?? 'text';
    $required = !empty($field['required']) ? 'required' : '';
    $placeholder = $field['placeholder'] ?? '';
    $maxlength = !empty($field['maxlength']) ? 'maxlength="' . (int)$field['maxlength'] . '"' : '';

    $fieldClasses = 'bm-field field-file-upload';
    $otherAttrs = '';

    if (!empty($field['attrs']) && is_array($field['attrs'])) {
        foreach ($field['attrs'] as $k => $v) {
            if ($k === 'class') {
                $fieldClasses .= ' ' . e($v);
            } else {
                $otherAttrs .= $k . '="' . e($v) . '" ';
            }
        }
    }
@endphp

<link rel="stylesheet" href="{{ bm_admin_directory_uri('html/dist/css/dropzone.min.css') }}">

<div class="{{ $fieldClasses }}" {!! $otherAttrs !!}>
    <label for="{{ $field_id }}" class="bm-field-label">
        {{ $label }} {!! $required ? '<span class="bm-required-label">*</span>' : '' !!}
    </label>

    <!-- Container Dropzone -->
    <div id="{{ $field_id }}-dropzone" class="dropzone bm-dropzone dz-clickable js-bm-dropzone">
        <!-- Thẻ script chứa cấu hình cấu trúc JSON -->
        <script class="js-bm-dropzone-config" type="application/json">
            {
                "url": "{{ route('bmforms.upload', ['form_id' => $form->id]) }}",
                "csrfToken": "{{ csrf_token() }}",
                "targetInput": "#{{ $field_id }}-hidden",
                "maxSize": {{ $field['max_file_size'] ?? 5 }},
                "maxFiles": {{ $field['max_file_upload'] ?? 1 }},
                "acceptedFiles": @json($field['allowed_file_extensions'] ?? null)
            }
        </script>

        <div class="dz-message">
            <svg viewBox="0 0 640 640" focusable="false" data-icon="inbox" width="50px" height="50px" fill="currentColor" aria-hidden="true">
                <path d="M352 173.3L352 384C352 401.7 337.7 416 320 416C302.3 416 288 401.7 288 384L288 173.3L246.6 214.7C234.1 227.2 213.8 227.2 201.3 214.7C188.8 202.2 188.8 181.9 201.3 169.4L297.3 73.4C309.8 60.9 330.1 60.9 342.6 73.4L438.6 169.4C451.1 181.9 451.1 202.2 438.6 214.7C426.1 227.2 405.8 227.2 393.3 214.7L352 173.3zM320 464C364.2 464 400 428.2 400 384L480 384C515.3 384 544 412.7 544 448L544 480C544 515.3 515.3 544 480 544L160 544C124.7 544 96 515.3 96 480L96 448C96 412.7 124.7 384 160 384L240 384C240 428.2 275.8 464 320 464zM464 488C477.3 488 488 477.3 488 464C488 450.7 477.3 440 464 440C450.7 440 440 450.7 440 464C440 477.3 450.7 488 464 488z"></path>
            </svg>
            <h3>Kéo thả file vào đây</h3>
            <p>Hoặc nhấn để chọn từ máy tính</p>
        </div>
    </div>

    <!-- Hidden input để lưu URL/TMP path trả về từ server -->
    <input type="text" class="bm-form-control" name="{{ $name }}[]" id="{{ $field_id }}-hidden" {{ $required }}>

    @if (!empty($field['description']))
        <div class="bm-description">{{ $field['description'] }}</div>
    @endif
    <span class="invalid-message" style="display:none"></span>
</div>