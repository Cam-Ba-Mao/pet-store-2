@include('bm-custom-fields::admin.fields._list', ['fields' => $before])

@if ($tabs)
<div class="{{ ($tabs[0]['tab']['placement'] ?? 'top') === 'left' ? 'is-vertical' : '' }}" data-tabs>
    <div class="bm-tabs-wrapper">
        <ul class="bm-tabs">
            @foreach ($tabs as $tab)
            <li class="bm-tab {{ $loop->first ? 'active' : '' }}" data-tab-target="#tab-{{ $id }}-{{ $loop->index }}">{{ $tab['tab']['label'] }}</li>
            @endforeach
        </ul>
    </div>
    <div class="bm-tab-content">
        @foreach ($tabs as $tab)
        <div id="tab-{{ $id }}-{{ $loop->index }}" data-tab-content class="{{ $loop->first ? 'show fade-in' : '' }}">
            @include('bm-custom-fields::admin.fields._list', ['fields' => $tab['fields']])
        </div>
        @endforeach
    </div>
</div>
@endif
