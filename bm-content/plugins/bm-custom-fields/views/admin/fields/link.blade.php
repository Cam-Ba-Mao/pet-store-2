@php
    \BmContent\Plugins\BmCustomFields\Classes\Fields::$hasLink = true;
    $isEmpty = !$value['url'] && !$value['title'];
@endphp
{{-- link.js điền ba ô ẩn từ hộp thoại #acf-link-modal --}}
<div class="bm-field-link {{ $isEmpty ? 'is-empty' : '' }}">
    <button type="button" class="bm-btn bm-field-link__select" id="{{ $inputId }}">Chọn liên kết</button>
    <div class="bm-field-link__value">
        <span class="bm-field-link__title">{{ $value['title'] }}</span>
        <a class="bm-field-link__url" href="{{ $value['url'] }}" target="_blank" rel="noopener">{{ $value['url'] }}</a>
        <i class="fa-solid fa-arrow-up-right-from-square {{ $value['target'] === '_blank' ? '' : 'hide' }}" title="Mở trong thẻ mới"></i>
        <button type="button" class="bm-field-link__edit" aria-label="Sửa liên kết"><i class="fa-solid fa-pencil"></i></button>
        <button type="button" class="bm-field-link__remove" aria-label="Bỏ liên kết"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <input type="hidden" name="{{ $inputName }}[title]" value="{{ $value['title'] }}" data-part="title">
    <input type="hidden" name="{{ $inputName }}[url]" value="{{ $value['url'] }}" data-part="url">
    <input type="hidden" name="{{ $inputName }}[target]" value="{{ $value['target'] }}" data-part="target">
</div>
