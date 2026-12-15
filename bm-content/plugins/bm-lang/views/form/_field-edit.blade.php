@php
    use Illuminate\Support\Facades\DB;

    // 1. Lấy trọn bộ danh sách ngôn ngữ
    $pllData = pll_get_languages_data(true);
    $activeLanguages = $pllData['collection'];
    $defaultSystemLang = $pllData['default_code'];

    // 2. Lấy thông tin translation hiện tại của Category này
    $translation = get_translation($objectId, TAXONOMY);
    $currentLang = $translation->lang ?? $defaultSystemLang;
    $currentGroup = $translation->translation_group ?? (request('translation_group') ?? $objectId);

    // Đường dẫn cờ
    $flagBaseUrl = plugin_url('bm-lang/assets/images/flags/');

    // 3. Lấy tất cả bản dịch đang liên kết trong nhóm này
    $groupTranslations = DB::table('bm_translations')
        ->where('object_type', TAXONOMY)
        ->where('translation_group', $currentGroup)
        ->get()
        ->keyBy('lang');
@endphp

{{-- HÀNG 1: CHỌN NGÔN NGỮ HIỆN TẠI --}}
<tr>
    <th scope="row"><label for="lang">Ngôn ngữ hiện tại</label></th>
    <td>
        <select name="lang" id="lang" class="bm-form-control" data-current="{{ $currentLang }}">
            @foreach ($activeLanguages as $langItem)
                <option value="{{ $langItem->code }}" @selected($currentLang == $langItem->code)>
                    {{ $langItem->name }}
                </option>
            @endforeach
        </select>
    </td>
</tr>

{{-- CÁC HÀNG TIẾP THEO: DANH SÁCH BẢN DỊCH LIÊN KẾT (Giống Post) --}}
@foreach ($activeLanguages as $langItem)
    @continue($langItem->code == $currentLang) {{-- Bỏ qua ngôn ngữ hiện tại --}}

    @php
        // Tìm xem trong group hiện tại đã có category nào thuộc ngôn ngữ này chưa
        $linkedTranslation = $groupTranslations->get($langItem->code);
        $linkedObjectId = $linkedTranslation ? $linkedTranslation->object_id : null;
        $linkedObject = $linkedObjectId ? $allObjects->firstWhere('id', $linkedObjectId) : null;

        // Icon cờ cho từng ngôn ngữ phụ
        $itemFlagImage = $langItem->icon ?? ($langItem->code . '.png');
        $itemFlagIcon = $flagBaseUrl . $itemFlagImage;
    @endphp
    <tr>
        <th scope="row">
            <label>Bản dịch tiếng: <strong>{{ strtoupper($langItem->code) }}</strong></label>
        </th>
        <td>
            <div class="select-language" style="display: flex; align-items: center; gap: 10px;">
                <img src="{{ $itemFlagIcon }}" width="16" height="11" alt="{{ $langItem->code }}">
                
                {{-- Select box chọn Category dịch thuật --}}
                <select name="translations[{{ $langItem->code }}]" class="bm-form-control" style="max-width: 300px;">
                    <option value="">-- Chọn danh mục dịch ({{ $langItem->name }}) --</option>
                    
                    @foreach ($allObjects as $p)
                        @if ($p->id != $objectId)
                            @php
                                $pTranslation = get_translation($p->id, TAXONOMY);
                                $pLang = $pTranslation->lang ?? $defaultSystemLang;
                            @endphp

                            {{-- Chỉ hiển thị danh mục thuộc đúng ngôn ngữ phụ này --}}
                            @if ($pLang == $langItem->code)
                                <option value="{{ $p->id }}" @selected($linkedObjectId == $p->id)>
                                    {{ $p->title }}
                                </option>
                            @endif
                        @endif
                    @endforeach
                </select>

                {{-- Nút sửa nhanh danh mục đã liên kết --}}
                @if (!empty($linkedObject))
                    <a href="{{ admin_url(TAXONOMY, 'edit', $linkedObject->id) }}" target="_blank" title="Sửa danh mục dịch">
                        <i class="fa-regular fa-pen-to-square fa-xl" style="color:#000;"></i>
                    </a>
                @endif
            </div>
        </td>
    </tr>
@endforeach