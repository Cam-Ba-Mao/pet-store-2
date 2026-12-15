@php
    // Sử dụng trực tiếp biến $id đã được đồng bộ
    $fileManagerUrl = "/bm-admin/filemanager/dialog.php?type=image&type_selection=single&field_id=" . $id;
    if (!empty($folderUpload)) {
        $fileManagerUrl .= "&fldr=" . urlencode($folderUpload);
    }
@endphp
<div class="bm-upload-button">
    @if(!empty($value))
    <div class="bm-upload-button__picture">
        <img src="{{ upload_url($value) ?: bm_admin_directory_uri('html/dist/images/no-thumbnail.png') }}" alt="{{ $name }}">           
    </div>
    @endif
    <button class="remove-thumbnail bm-btn {{ !empty($value) ? '' : 'hide' }}" type="button">Xóa ảnh</button>
    <button class="set-thumbnail bm-btn btn-upload {{ !empty($value) ? 'hide' : '' }}" 
            type="button" 
            data-src="{{ $fileManagerUrl }}">
        Chọn ảnh
    </button>
    <input type="hidden" name="{{ $name }}" value="{{ $value ?? '' }}" id="{{ $id }}" onchange="changeUpload('#{{ $id }}')">
</div>