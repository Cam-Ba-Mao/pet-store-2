@php
    $fileManagerUrl = "/bm-admin/filemanager/dialog.php?type=1&multiple=0&field_id=" . str_slug($name);
    if (!empty($folderUpload)) {
        $fileManagerUrl .= "&fldr=" . urlencode($folderUpload);
    }
@endphp
<div class="metabox" id="post-galleries">
    <div class="metabox__header">
        <h3>Hình phụ sản phẩm</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        <div class="gallery-box" id="gallery-box-gallery">
            @if(!empty($value))
                <div class="galleries ui-sortable">
                    @foreach($value as $index => $img)
                        <div class="gallery-item gallery-item-{{ $index }}">
                            <div class="inner">
                                <img src="{{ upload_url($img['value']) }}" onclick="UPLOAD.editName('gallery',{{ $index }});">
                                <button class="del button" onclick="UPLOAD.del('gallery',{{ $index }});"></button>
                                <input name="gallery[{{ $index }}][title]" type="hidden" value="{{ $img['title'] ?? '' }}">
                                <input type="hidden" value="{{ $img['value'] }}" name="gallery[{{ $index }}][value]">
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="upload-btn">
                <a class="btn-popup bm-btn" href="{{ $fileManagerUrl }}" onclick="return UPLOAD.popup('gallery')">Thêm ảnh</a>
            </div>
            <input type="hidden" name="gallerys" value="" id="{{ $name }}" onchange="UPLOAD.change('gallery')">
        </div>
    </div>
</div>