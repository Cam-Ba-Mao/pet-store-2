<div class="metabox" id="post-tag">
    <div class="metabox__header">
        <h3>{{ __('post::tag.Thẻ') }}</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        <div class="tagsdiv">
            <div class="jaxtag" id="jaxtag">
                <div class="jaxtag__inner">
                    <input type="text" class="bm-form-control" name="newtag">
                    <button class="bm-btn tagadd" type="button">{{ __('admin::global.Thêm') }}</button>
                </div>
                <p class="bm-description">{{ __('post::post.Phân cách nhau bởi dấu phẩy (,).') }}</p>
            </div>
            <ul class="tagchecklist">
                @php
                    $currentPost = isset($post) ? $post : (isset($object) ? $object : null);
                @endphp
                @if($currentPost && method_exists($currentPost, 'tags'))
                    @foreach($currentPost->tags as $tag)
                        <li>
                            <i class="remove-tag-icon fa fa-times-circle"></i>
                            <span>{{ $tag->title }}</span>
                            <input type="hidden" name="tag_ids[]" value="{{ $tag->id }}">
                        </li>
                    @endforeach
                @endif
            </ul>
            <div class="tagcloud-list">
                <a class="tagcloud-link">{{ __('post::post.Chọn từ những thẻ được dùng nhiều') }}</a>
            </div>
        </div>
    </div>
</div>