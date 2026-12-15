<div class="bm-form-field">
    <label class="bm-field-label" for="{{ $inputId }}">{{ $field['label'] }}</label>
    {{-- Ép ID đồng bộ từ addMetaField vào component upload đơn lẻ --}}
    {!! form_field_upload($inputName, $value, $folderUpload, $inputId) !!}
</div>