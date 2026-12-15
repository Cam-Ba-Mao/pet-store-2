<tr class="form-field">
    <th scope="row">
        <label for="friendly_title">Meta Title</label>
    </th>
    <td>
        <input class="bm-form-control" type="text" id="friendly_title" name="seo_title" value="{{ $object->seo_title ?? '' }}">
        <p class="bm-description">
            Thẻ tiêu đề trang hiệu quả phải dài từ 10-60 ký tự, bao gồm cả dấu cách. 
            <span class="word_length orange">0</span>
        </p>
    </td>
</tr>

<tr class="form-field">
    <th scope="row">
        <label for="metadesc">Meta Description</label>
    </th>
    <td>
        <textarea class="bm-form-control" id="metadesc" name="meta_desc" cols="40" rows="3" style="height: 72px; overflow: hidden;">{{ $object->meta_desc ?? '' }}</textarea>
        <p class="bm-description">
            Thẻ Meta Description hiệu quả phải dài từ 160-300 ký tự, ngắn gọn và chứa các từ khóa tốt nhất. 
            <span class="word_length">0</span>
        </p>
    </td>
</tr>
<tr class="form-field">
    <th scope="row">
        <label>Robots Meta</label>
    </th>
    <td>
        @php
            $is_noindex = $object->is_robots_noindex ?? 0;
        @endphp
        <label class="td-check">
            <input type="checkbox" name="noindex" value="1" {{ $is_noindex ? 'checked' : '' }}>
            Noindex, follow
        </label>
    </td>
</tr>