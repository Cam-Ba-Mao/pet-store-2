<label class="switch">
    <input type="checkbox" name="{{ $inputName }}" id="{{ $inputId }}" value="1" data-default="{{ $field['default'] ?? '' }}" {{ $value ? 'checked' : '' }}>
    <span class="slider round"></span>
</label>
