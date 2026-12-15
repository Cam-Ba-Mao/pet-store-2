@php
$postCat = $post->categories->firstWhere('id', $cat->id);
@endphp

<li>
    <label>
        <input type="checkbox" name="categories[]" value="{{ $cat->id }}"
            {{ $postCat ? 'checked' : '' }}>

        <input type="radio" name="cat_id" value="{{ $cat->id }}"
            {{ $postCat && $postCat->pivot->is_primary ? 'checked' : '' }}>

        {{ $cat->title }}
    </label>

    @if($cat->children->count())
        <ul class="ul-select-sub">
            @foreach($cat->children as $child)
                @include('post::partials._category_item', ['cat' => $child, 'post' => $post])
            @endforeach
        </ul>
    @endif
</li>
