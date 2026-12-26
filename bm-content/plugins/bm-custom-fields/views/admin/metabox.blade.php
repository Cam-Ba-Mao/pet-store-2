<div class="metabox acf" id="post-{{ $slug }}">
    <div class="metabox__header">
        <h3>{{ $group->title }}</h3>
        <div class="metabox__actions">
            <a href="{{ admin_url('bm-custom-fields', 'edit', $group->id) }}" tooltip="Chỉnh sửa nhóm trường"><i class="fa-solid fa-gear"></i></a>
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        <input type="hidden" name="acf_group" value="{{ $group->id }}">
        {!! \BmContent\Plugins\BmCustomFields\Classes\Fields::renderGroup($fields, $values, "fields[{$slug}]", "fields_{$slug}") !!}
    </div>
</div>
