<tr>
    <th scope="row"><label for="lang">Ngôn ngữ hiện tại</label></th>
    <td>
        <select name="lang" id="lang" class="bm-form-control" data-current="{{ $currentLang }}">
            @include('bm-lang::form._lang-options')
        </select>
    </td>
</tr>

@foreach ($languages as $language)
    @continue($language->code === $currentLang)
    <tr>
        <th scope="row">
            <label>Bản dịch tiếng: <strong>{{ strtoupper($language->code) }}</strong></label>
        </th>
        <td>
            <div class="select-language" style="gap: 10px;">
                <img src="{{ pll_flag_url($language) }}" width="16" height="11" alt="{{ $language->code }}">
                @include('bm-lang::form._translation-select', ['noun' => 'danh mục', 'style' => 'max-width: 300px;'])
                @isset ($linked[$language->code])
                    <a href="{{ admin_url($type, 'edit', $linked[$language->code]) }}" target="_blank" title="Sửa danh mục dịch">
                        <i class="fa-regular fa-pen-to-square fa-xl" style="color:#000;"></i>
                    </a>
                @endisset
            </div>
        </td>
    </tr>
@endforeach
