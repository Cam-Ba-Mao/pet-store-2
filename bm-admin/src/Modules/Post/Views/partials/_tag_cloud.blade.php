<div class="div-select tag-cloud">
    <ul class="ul-select">
        @foreach($tags as $tag)
        <li>
            <div class="tag-cloud-link" data-term_id="{{ $tag->id }}" style="font-size:100%">{{ $tag->title }}</div>
        </li>
        @endforeach
    </ul>
</div>
