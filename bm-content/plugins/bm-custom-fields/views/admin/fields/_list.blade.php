@php use BmContent\Plugins\BmCustomFields\Classes\Fields; @endphp
{{-- Các trường thường đứng liền nhau nằm chung một khung, bộ lặp đứng riêng --}}
@foreach (collect($fields)->chunkWhile(fn ($field, $i, $chunk) => $field['type'] !== 'repeater' && $chunk->last()['type'] !== 'repeater') as $chunk)
    @if ($chunk->first()['type'] !== 'repeater')<div class="bm-field-container">@endif
    @foreach ($chunk as $field)
        {!! Fields::render($field, Fields::valueOf($field, $values), "{$name}[{$field['key']}]", "{$id}_{$field['key']}") !!}
    @endforeach
    @if ($chunk->first()['type'] !== 'repeater')</div>@endif
@endforeach
