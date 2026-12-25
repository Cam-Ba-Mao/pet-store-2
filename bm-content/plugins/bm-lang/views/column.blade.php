{{-- Cột ngôn ngữ trong danh sách: cờ hiện tại | sửa hoặc thêm từng bản dịch --}}
@php $current = $languages->firstWhere('code', $currentLang); @endphp
<div class="lang-column">
    <a href="{{ admin_url($type, 'edit', $objectId) }}" tooltip="Ngôn ngữ hiện tại: {{ $currentLang }}">
        @if ($current)
            <img src="{{ pll_flag_url($current) }}" width="16" height="11" alt="{{ $currentLang }}">
        @else
            {{ strtoupper($currentLang) }}
        @endif
    </a>
    <span style="color: #ccc;">|</span>
    <div class="translation-actions">
        @foreach ($languages as $language)
            @continue($language->code === $currentLang)
            @if (isset($translations[$language->code]))
                <a href="{{ admin_url($type, 'edit', $translations[$language->code]) }}" tooltip="Chỉnh sửa bản dịch ({{ $language->name }})" style="margin-right: 5px;"><i class="fa-regular fa-pen-to-square fa-lg" style="color:#0073aa;"></i></a>
            @else
                <a href="{{ admin_url($type, $createAction, array_filter(['new_lang' => $language->code, 'translation_group' => $group])) }}" tooltip="Thêm bản dịch ({{ $language->name }})" style="margin-right: 5px;"><i class="fa-solid fa-plus fa-lg" style="color:#0073aa;"></i></a>
            @endif
        @endforeach
    </div>
</div>
