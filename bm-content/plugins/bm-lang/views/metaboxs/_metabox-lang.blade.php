<div class="metabox" id="lang-page">
    <div class="metabox__header">
        <h3>Ngôn ngữ</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        <div class="bm-field-container">
            <div class="bm-form-field">
                <label class="bm-field-label" for="lang">Ngôn ngữ hiện tại</label>
                @if (request('translation_group'))
                    <input type="hidden" name="translation_group" value="{{ request('translation_group') }}">
                @endif
                <select name="lang" id="lang" class="bm-form-control" data-current="{{ $currentLang }}">
                    @include('bm-lang::form._lang-options')
                </select>
            </div>

            @foreach ($languages as $language)
                @continue($language->code === $currentLang)
                <div class="bm-form-field">
                    <label class="bm-field-label">Bản dịch tiếng: <strong>{{ strtoupper($language->code) }}</strong></label>
                    <div class="select-language">
                        <div class="select-language__wrap">
                            <img src="{{ pll_flag_url($language) }}" width="16" height="11" alt="{{ $language->code }}">
                            @isset ($linked[$language->code])
                                <a href="{{ admin_url($type, 'edit', $linked[$language->code]) }}" target="_blank" title="Sửa bài dịch">
                                    <i class="fa-regular fa-pen-to-square fa-xl" style="color:#000;"></i>
                                </a>
                            @endisset
                        </div>
                        @include('bm-lang::form._translation-select', ['noun' => 'bài'])
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
