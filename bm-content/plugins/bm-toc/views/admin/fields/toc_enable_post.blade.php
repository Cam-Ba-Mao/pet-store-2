@php
    $objectId = $object->id ?? null;
    $postType = str_contains(get_class($object), 'PageModel') ? 'page' : 'post';
    
    // get_option trả về mảng trực tiếp
    $allowedPostTypes = (array) get_option('bm_toc_posttypes', []);
    $isAllowedGlobally = in_array($postType, $allowedPostTypes);

    $isEnabled = ($postType === 'page') 
        ? get_page_meta($objectId, 'bm_toc_enable_post', true) 
        : get_post_meta($objectId, 'bm_toc_enable_post', true);

    // Chuẩn hóa: Nếu chưa từng lưu (null/rỗng) -> Mặc định là bật (1). Nếu đã lưu 0 -> Tắt.
    $checked = ($isEnabled === null || $isEnabled === '' || (int)$isEnabled === 1) ? 'checked' : '';
@endphp

@if($isAllowedGlobally)
    <div class="post-noindex">
        <label class="td-check">
            <input type="checkbox" name="bm_toc_enable_post" value="1" {{ $checked }}>
            Hiển thị Mục lục (ToC)
        </label>
    </div>
@endif