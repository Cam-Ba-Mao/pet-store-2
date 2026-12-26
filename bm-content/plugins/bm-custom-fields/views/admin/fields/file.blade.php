{{-- Ô ..._pick chỉ để nhận file từ Media, script.js chuyển sang ô chính --}}
<div class="bm-field-file" data-media="file">
    <a class="bm-field-file__name {{ $value ? '' : 'hide' }}" href="{{ upload_url($value) }}" target="_blank"><i class="fa-solid fa-paperclip"></i> <span>{{ basename((string) $value) }}</span></a>
    <button type="button" class="bm-btn btn-upload" data-src="/bm-admin/filemanager/dialog.php?type_selection=single&field_id={{ $inputId }}_pick">Chọn file</button>
    <button type="button" class="bm-btn bm-field-file__remove {{ $value ? '' : 'hide' }}">Bỏ file</button>
    <input type="hidden" name="{{ $inputName }}" id="{{ $inputId }}" value="{{ $value }}">
    <input type="hidden" id="{{ $inputId }}_pick">
</div>
