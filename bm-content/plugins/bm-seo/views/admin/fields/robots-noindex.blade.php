@php
    $is_noindex = $object->is_robots_noindex ?? 0;
@endphp
<div class="post-noindex">
    <label class="td-check">
        <input type="checkbox" name="noindex" value="1" {{ $is_noindex ? 'checked' : '' }}>
        Noindex, follow
    </label>
</div>