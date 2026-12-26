@php use BmContent\Plugins\BmCustomFields\Classes\Fields; @endphp
{{-- data-name, data-id: tiền tố để script.js đánh lại số hàng --}}
<div class="bm-field-repeater" data-name="{{ $inputName }}" data-id="{{ $inputId }}" data-key="{{ $field['key'] }}" data-type="{{ $field['type'] }}" @if (!empty($field['conditions'])) data-conditions="{{ json_encode($field['conditions']) }}" @endif @if (!empty($field['required'])) data-required @endif>
    <div class="bm-field-repeater__label">{{ $field['label'] }}@include('bm-custom-fields::admin.fields._required')</div>
    @include('bm-custom-fields::admin.fields._instructions')
    <div class="bm-field-repeater__items">
        @foreach ($value ?: [[]] as $i => $row)
        <div class="bm-field-repeater-item" data-index="{{ $i }}">
            <div class="bm-field-repeater-field">
                <div class="bm-field-container">
                    @foreach ($field['sub_fields'] ?? [] as $sub)
                    {!! Fields::render($sub, Fields::valueOf($sub, $row), "{$inputName}[{$i}][{$sub['key']}]", "{$inputId}_{$i}_{$sub['key']}") !!}
                    @endforeach
                </div>
            </div>
            <div class="bm-field-repeater-actions">
                <button type="button" class="bm-btn move-row"><i class="fa fa-arrows-alt"></i></button>
                <button type="button" class="bm-btn copy-row" tooltip="Copy row"><i class="fa-regular fa-copy"></i></button>
                <button type="button" class="bm-btn add-row" tooltip="Add row"><i class="fa-solid fa-circle-plus"></i></button>
                <button type="button" class="bm-btn remove-row" tooltip="Remove row"><i class="fa-solid fa-circle-minus"></i></button>
            </div>
        </div>
        @endforeach
    </div>
    <div class="bm-field-repeater-submit">
        <button type="button" class="bm-btn add-item">Add Item</button>
    </div>
</div>
