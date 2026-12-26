<div class="bm-form-field" data-key="{{ $field['key'] }}" data-type="{{ $field['type'] }}" @if (!empty($field['conditions'])) data-conditions="{{ json_encode($field['conditions']) }}" @endif @if (!empty($field['required'])) data-required @endif>
    <label class="bm-field-label" for="{{ $inputId }}">{{ $field['label'] }}@include('bm-custom-fields::admin.fields._required')</label>
    @include($input)
    @include('bm-custom-fields::admin.fields._instructions')
</div>
