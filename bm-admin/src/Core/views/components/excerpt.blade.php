<div class="metabox">
    <div class="metabox__header">
        <h3>{{ __('admin::global.Mô tả ngắn') }}</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        <textarea class="bm-form-control" id="short" name="excerpt" cols="40" rows="3" value="">{{ $object->excerpt ?? '' }}</textarea>
    </div>
</div>