<div class="metabox" id="lang-page">
    <div class="metabox__header">
        <h3>Ngôn ngữ</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        @php
            use Illuminate\Support\Facades\DB;
            $objectId = $objectId ?? 0;

            // 🔹 1. Lấy trọn bộ danh sách ngôn ngữ
            $pllData = pll_get_languages_data(true);
            $activeLanguages = $pllData['collection'];
            $defaultSystemLang = $pllData['default_code'];

            // Mặc định ban đầu
            $currentLang = $defaultSystemLang;
            $currentGroup = 0;
            $groupTranslations = collect(); // Tạo một collection rỗng thay vì query DB khi tạo mới

            // 🔹 2. Nếu là trang CHỈNH SỬA (objectId > 0)
            if ($objectId > 0) {
                $translation = get_translation($objectId, TAXONOMY);
                $currentLang = $translation->lang ?? $defaultSystemLang;
                $currentGroup = $translation->translation_group ?? $objectId;

                $groupTranslations = DB::table('bm_translations')
                    ->where('object_type', TAXONOMY)
                    ->where('translation_group', $currentGroup)
                    ->get()
                    ->keyBy('lang');
            } else {
                // 🔹 3. Nếu là trang TẠO MỚI nhưng có truyền lang và translation_group từ URL
                if (request()->has('new_lang')) {
                    $currentLang = request('new_lang');
                }
                
                if (request()->has('translation_group')) {
                    $currentGroup = request('translation_group');
                    
                    // Query tìm các bài viết đã tồn tại trong nhóm này để auto select
                    $groupTranslations = DB::table('bm_translations')
                        ->where('object_type', TAXONOMY)
                        ->where('translation_group', $currentGroup)
                        ->get()
                        ->keyBy('lang');
                }
            }

            // Định nghĩa base URL của thư mục chứa flag
            $flagBaseUrl = plugin_url('bm-lang/assets/images/flags/');
        @endphp
        
        <div class="bm-field-container">
            <div class="bm-form-field">
                <label class="bm-field-label" for="lang">Ngôn ngữ hiện tại</label>
                @if(request()->has('translation_group'))
                    <input type="hidden" name="translation_group" value="{{ request('translation_group') }}">
                @endif
                <select name="lang" id="lang" class="bm-form-control" data-current="{{ $currentLang }}">
                    @foreach ($activeLanguages as $langItem)
                        <option value="{{ $langItem->code }}" @selected($currentLang == $langItem->code)>
                            {{ $langItem->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            @foreach ($activeLanguages as $langItem)
                @continue($langItem->code == $currentLang) {{-- Bỏ qua ngôn ngữ hiện tại --}}

                @php
                    // Tìm xem trong group hiện tại đã có bài nào thuộc ngôn ngữ $langItem->code chưa
                    $linkedTranslation = $groupTranslations->get($langItem->code);
                    $linkedObjectId = $linkedTranslation ? $linkedTranslation->object_id : null;
                    $linkedObject = $linkedObjectId ? $allObjects->firstWhere('id', $linkedObjectId) : null;

                    // 🔹 Xử lý icon cờ ĐÚNG cho từng dòng ngôn ngữ phụ phụ thuộc vào vòng lặp
                    $itemFlagImage = $langItem->icon ?? ($langItem->code . '.png');
                    $itemFlagIcon = $flagBaseUrl . $itemFlagImage;
                @endphp

                <div class="bm-form-field">
                    <label class="bm-field-label">Bản dịch tiếng: <strong>{{ strtoupper($langItem->code) }}</strong></label>
                    <div class="select-language">
                        <div class="select-language__wrap">
                            <img src="{{ $itemFlagIcon }}" width="16" height="11" alt="{{ $langItem->code }}">
                            {{-- Nút sửa bài dịch nếu đã được liên kết --}}
                            @if (!empty($linkedObject))
                                <a href="{{ admin_url(TAXONOMY, 'edit', $linkedObject->id) }}" target="_blank" title="Sửa bài dịch">
                                    <i class="fa-regular fa-pen-to-square fa-xl" style="color:#000;"></i>
                                </a>
                            @endif
                        </div>
                        {{-- Đặt name dạng mảng hoặc định danh theo lang để backend dễ xử lý khi save --}}
                        <select name="translations[{{ $langItem->code }}]" class="bm-form-control">
                            <option value="">-- Chọn bài dịch ({{ $langItem->name }}) --</option>
                            
                            @foreach ($allObjects as $p)
                                @if ($p->id != $objectId)
                                    @php
                                        $pTranslation = get_translation($p->id, TAXONOMY);
                                        $pLang = $pTranslation->lang ?? $defaultSystemLang;
                                    @endphp

                                    {{-- Chỉ hiển thị các bài thuộc đúng ngôn ngữ của select này --}}
                                    @if ($pLang == $langItem->code)
                                        <option value="{{ $p->id }}" @selected($linkedObjectId == $p->id)>
                                            {{ $p->title }}
                                        </option>
                                    @endif
                                @endif
                            @endforeach
                        </select>
                        
                    </div>
                </div>
            @endforeach

        </div>
    </div>
</div>