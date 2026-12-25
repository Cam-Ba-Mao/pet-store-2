@php
    $label = function ($language) use ($args) {
        $html = $args['show_flags']
            ? '<img src="' . e($language['flag']) . '" alt="' . e(strtoupper($language['slug'])) . '" width="28" height="20"' . ($args['dropdown'] ? '' : ' style="margin-right: 5px; vertical-align: middle;"') . '>'
            : '';

        if (!$args['show_names']) {
            return $html;
        }

        return $html . ($args['dropdown'] ? '<span>' . e($language['name']) . '</span>' : e($language['name']));
    };
@endphp
@if ($args['dropdown'])
    <div class="bm-dropdown">
        <button class="bm-dropdown-toggle" type="button">{!! $label($current) !!}</button>
        <ul class="bm-dropdown-menu">
            @foreach ($languages as $language)
                <li class="bm-dropdown-item lang-item-{{ $language['slug'] }}">
                    <a href="{{ $language['url'] }}">{!! $label($language) !!}</a>
                </li>
            @endforeach
        </ul>
    </div>
@else
    @foreach ($languages as $language)
        <li class="lang-item lang-item-{{ $language['slug'] }}{{ $language['current_lang'] ? ' current-lang' : '' }}">
            <a href="{{ $language['url'] }}">{!! $label($language) !!}</a>
        </li>
    @endforeach
@endif
