{{-- $selected: ngôn ngữ đang lọc, null là tất cả --}}
<li{!! $selected ? ' class="filtered-languages"' : '' !!}>
    <a href="{{ $baseUrl }}?lang=all" title="Lọc nội dung theo ngôn ngữ">
        @if ($selected)
            <img src="{{ pll_flag_url($selected) }}" width="16" height="11" alt="{{ $selected->name }}" style="vertical-align: middle;">
        @else
            <i class="fa-solid fa-language" style="font-size: 14px;"></i>
        @endif
        <span class="title">{{ $selected->name ?? 'Hiển thị tất cả ngôn ngữ' }}</span>
    </a>
    <ul class="dropdown-menu" style="display: none;">
        @if ($selected)
            <li>
                <a href="{{ $baseUrl }}?lang=all">
                    <i class="fa-solid fa-language" style="font-size: 14px;"></i>
                    <span>Hiển thị tất cả ngôn ngữ</span>
                </a>
            </li>
        @endif
        @foreach ($languages as $language)
            @continue($selected && $selected->code === $language->code)
            <li>
                <a href="{{ $baseUrl }}?lang={{ $language->code }}">
                    <img src="{{ pll_flag_url($language) }}" width="16" height="11" alt="{{ $language->name }}" style="vertical-align: middle;">
                    <span>{{ $language->name }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</li>
