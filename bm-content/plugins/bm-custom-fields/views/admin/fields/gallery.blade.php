{{-- Ô ..._pick chỉ để nhận ảnh từ Media, script.js thêm ảnh vào danh sách --}}
<div class="bm-field-gallery" data-media="gallery" data-name="{{ $inputName }}">
    <div class="bm-field-gallery__items">
        @foreach ($value as $image)
        <div class="bm-field-gallery__item">
            <img src="{{ upload_url($image) }}" alt="">
            <button type="button" class="bm-field-gallery__remove" aria-label="Bỏ ảnh">&times;</button>
            <input type="hidden" name="{{ $inputName }}[]" value="{{ $image }}">
        </div>
        @endforeach
    </div>
    <button type="button" class="bm-btn btn-upload" data-src="/bm-admin/filemanager/dialog.php?type=image&field_id={{ $inputId }}_pick">Thêm ảnh</button>
    <input type="hidden" id="{{ $inputId }}_pick">
</div>
