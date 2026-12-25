@if (request('translation_group'))
    <input type="hidden" name="translation_group" value="{{ request('translation_group') }}">
@endif

<div class="bm-form-field">
    <label class="bm-field-label" for="main_lang_select">Ngôn ngữ của danh mục này</label>
    <select name="lang" class="bm-form-control" id="main_lang_select">
        @include('bm-lang::form._lang-options')
    </select>
</div>

<div class="bm-translation-links-group" style="margin-top: 15px;">
    <label class="bm-field-label">Liên kết bản dịch</label>

    {{-- Dòng trùng với ngôn ngữ đang chọn được ẩn bằng script.js --}}
    @foreach ($languages as $language)
        <div class="bm-form-field translation-row" data-lang="{{ $language->code }}" style="margin-bottom: 10px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <img src="{{ pll_flag_url($language) }}" width="16" height="11" alt="{{ $language->code }}">
                <span style="min-width: 120px;">Tiếng {{ strtoupper($language->code) }}:</span>
                @include('bm-lang::form._translation-select', ['noun' => 'danh mục', 'style' => 'max-width: 350px;'])
            </div>
        </div>
    @endforeach
</div>
