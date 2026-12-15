<div class="metabox" id="post-thumbnail">
    <div class="metabox__header">
        <h3>{{ __('admin::global.Ảnh đại diện') }}</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        {!! form_field_upload('thumbnail', $object->thumbnail ?? '', $folderUpload, null) !!}
    </div>
</div>