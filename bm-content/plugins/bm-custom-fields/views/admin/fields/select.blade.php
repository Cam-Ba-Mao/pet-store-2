@php
    use BmContent\Plugins\BmCustomFields\Classes\Fields;
    $multiple = Fields::isMultiple($field);
    $selected = array_map('strval', (array) $value);
@endphp
{{-- Chọn một mục thì không đặt data-placeholder, vì BMSelect sẽ bỏ mất mục đang chọn --}}
<select id="{{ $inputId }}" name="{{ $inputName }}{{ $multiple ? '[]' : '' }}" class="bm-form-control" @if ($multiple) data-multiple="1" data-placeholder="Chọn dữ liệu..." multiple @endif>
    @if (!$multiple)
    <option value="">-- Chọn --</option>
    @endif
    @foreach (Fields::options($field, $selected) as $option => $label)
    <option value="{{ $option }}" {{ in_array((string) $option, $selected, true) ? 'selected' : '' }}>{{ $label }}</option>
    @endforeach
</select>
