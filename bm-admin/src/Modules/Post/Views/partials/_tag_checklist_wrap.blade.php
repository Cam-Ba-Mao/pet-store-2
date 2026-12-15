<ul class="tagchecklist">
    @foreach($tags as $tag)
        <li>
            <i class="remove-tag-icon fa fa-times-circle"></i>
            <span>{{ $tag->title }}</span>
            <input type="hidden" name="tag_ids[]" value="{{ $tag->id }}">
        </li>
    @endforeach
</ul>
