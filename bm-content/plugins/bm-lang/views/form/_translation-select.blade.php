{{-- Ô chọn bản dịch của 1 ngôn ngữ: $language, $linked, $options, $noun, $style --}}
@php $selectedId = old('translations.' . $language->code, $linked[$language->code] ?? null); @endphp
<select name="translations[{{ $language->code }}]" class="bm-form-control"@isset($style) style="{{ $style }}"@endisset>
    <option value="">-- Chọn {{ $noun }} dịch ({{ $language->name }}) --</option>
    @foreach ($options[$language->code] ?? [] as $item)
        <option value="{{ $item->id }}" @selected($selectedId == $item->id)>{{ $item->title }}</option>
    @endforeach
</select>
