@php
    use Illuminate\Support\Facades\DB;

    // 1. Lấy danh sách ngôn ngữ
    $pllData = pll_get_languages_data(true);
    $activeLanguages = $pllData['collection'];
    $defaultSystemLang = $pllData['default_code'];

    // Đường dẫn cờ
    $flagBaseUrl = plugin_url('bm-lang/assets/images/flags/');

    // Ưu tiên: old() -> request('lang') -> defaultSystemLang
    $selectedLang = old('lang', request('new_lang', $defaultSystemLang));
    $translationGroup = request('translation_group');

    // 🔹 Lấy danh sách các bản dịch đã có trong nhóm nếu truyền translation_group từ URL
    $groupTranslations = collect();
    if ($translationGroup) {
        $groupTranslations = DB::table('bm_translations')
            ->where('object_type', TAXONOMY)
            ->where('translation_group', $translationGroup)
            ->get()
            ->keyBy('lang');
    }
    // dd($translationGroup, TAXONOMY, $groupTranslations);
@endphp

{{-- Input ẩn để giữ translation_group từ URL --}}
@if($translationGroup)
    <input type="hidden" name="translation_group" value="{{ $translationGroup }}">
@endif

<div class="bm-form-field">
    <label class="bm-field-label" for="lang">Ngôn ngữ của danh mục này</label>
    <select name="lang" class="bm-form-control" id="main_lang_select">
        @foreach ($activeLanguages as $langItem)
            <option value="{{ $langItem->code }}" @selected($selectedLang == $langItem->code)>
                {{ $langItem->name }}
            </option>
        @endforeach
    </select>
</div>

<div class="bm-translation-links-group" style="margin-top: 15px;">
    <label class="bm-field-label">Liên kết bản dịch</label>
    
    @foreach ($activeLanguages as $langItem)
        @php
            $itemFlagImage = $langItem->icon ?? ($langItem->code . '.png');
            $itemFlagIcon = $flagBaseUrl . $itemFlagImage;

            // Lấy ID bản dịch đã có trong nhóm (nếu có)
            $linkedTranslation = $groupTranslations->get($langItem->code);
            $linkedObjectId = $linkedTranslation ? $linkedTranslation->object_id : null;
        @endphp
        
        <div class="bm-form-field translation-row" data-lang="{{ $langItem->code }}" style="margin-bottom: 10px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <img src="{{ $itemFlagIcon }}" width="16" height="11" alt="{{ $langItem->code }}">
                <span style="min-width: 120px;">Tiếng {{ strtoupper($langItem->code) }}:</span>
                
                <select name="translations[{{ $langItem->code }}]" class="bm-form-control" style="max-width: 350px;">
                    <option value="">-- Chọn danh mục dịch ({{ $langItem->name }}) --</option>
                    @foreach ($allObjects as $p)
                        @php
                            $pTranslation = get_translation($p->id, TAXONOMY);
                            $pLang = $pTranslation->lang ?? $defaultSystemLang;
                            
                            // Kiểm tra selected: Ưu tiên old() -> Bài viết đã có trong translation_group
                            $isSelected = old("translations." . $langItem->code) == $p->id || ($linkedObjectId == $p->id);
                        @endphp
                        
                        {{-- Chỉ hiển thị danh mục thuộc đúng ngôn ngữ phụ của dòng này --}}
                        @if ($pLang == $langItem->code)
                            <option value="{{ $p->id }}" @selected($isSelected)>
                                {{ $p->title }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>
        </div>
    @endforeach
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const mainLangSelect = document.getElementById('main_lang_select');
    const translationRows = document.querySelectorAll('.translation-row');

    function toggleTranslationRows() {
        const selectedLang = mainLangSelect.value;
        translationRows.forEach(row => {
            if (row.getAttribute('data-lang') === selectedLang) {
                row.style.display = 'none'; // Ẩn dòng trùng với ngôn ngữ chính đang chọn
                row.querySelector('select').value = ''; // Reset select box đó
            } else {
                row.style.display = 'block';
            }
        });
    }

    mainLangSelect.addEventListener('change', toggleTranslationRows);
    toggleTranslationRows(); // Chạy lần đầu khi load trang
});
</script>