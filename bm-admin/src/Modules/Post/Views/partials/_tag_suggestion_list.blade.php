<ul class="jaxtag__list">
    @foreach($tags as $tag)
        <li>
            <button type="button" class="bm-btn" value="{{ $tag->id }}">{{ $tag->title }}</button>
        </li>
    @endforeach
</ul>
