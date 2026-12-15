@extends('admin::layouts.admin_layout')
@section('title', 'Sửa Nhóm cấu hình')
@section('content')
<div class="bm-admin-title">
    <h1>Sửa Nhóm cấu hình</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'update', $acf->id) }}" method="POST">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row"><label for="title">Tên nhóm cấu hình</label></th>
                <td>
                    <input type="text" name="title" id="title" class="bm-form-control regular-text" value="{{ $acf->title }}" required placeholder="Ví dụ: Cấu hình trang Giới thiệu">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="template">Áp dụng cho Template</label></th>
                <td>
                    <select name="template" id="template" class="bm-form-control" required>
                        <option value="">-- Chọn Nơi Áp Dụng --</option>
                        
                        <optgroup label="Page Templates">
                            @foreach ($templates as $path => $label)
                                <option value="{{ $path }}" {{ $acf->field_type == $path ? 'selected' : '' }}>
                                    {{ $label }} ({{ $path }})
                                </option>
                            @endforeach
                        </optgroup>

                        <optgroup label="Hệ Thống Option Pages">
                            <option value="option_page/general-settings" {{ $acf->field_type == 'option_page/general-settings' ? 'selected' : '' }}>
                                Cấu hình chung (Option Page)
                            </option>
                            <option value="option_page/footer-settings" {{ $acf->field_type == 'option_page/footer-settings' ? 'selected' : '' }}>
                                Cấu hình Footer (Option Page)
                            </option>
                        </optgroup>
                    </select>
                </td>
            </tr>
            
            <tr>
                <th scope="row"><label>Thiết lập các Fields</label></th>
                <td>
                    <div class="acf-field-builder-container" style="background: #fdfdfd; border: 1px solid #ccd0d4; padding: 15px; border-radius: 4px;">
                        <ul id="acf-fields-list" style="list-style: none; padding: 0; margin: 0;">
                            @foreach($savedFields as $index => $field)
                                @php
                                    $fieldType = $field['type'] ?? 'text';
                                    $subFields = $field['sub_fields'] ?? [];
                                    $placement = $field['placement'] ?? 'top';
                                @endphp
                                <li class="field-item-row" draggable="true" style="background: #fff; border: 1px solid #dcdcde; padding: 15px; margin-bottom: 15px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); transition: all 0.2s;">
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <span class="sort-handle" style="cursor: move; color: #a7aaad; font-size: 18px; user-select: none;">&#x2630;</span>
                                        
                                        <div style="flex: 2;">
                                            <small style="color:#72777c; font-weight:bold; display:block; margin-bottom:4px;">Nhãn hiển thị (Label)</small>
                                            <input type="text" name="fields[{{ $index }}][label]" value="{{ $field['label'] ?? '' }}" class="bm-form-control field-label" required style="width: 100%;">
                                        </div>
                                        
                                        <div style="flex: 2;">
                                            <small style="color:#72777c; font-weight:bold; display:block; margin-bottom:4px;">Từ khóa biến (Key/Name)</small>
                                            <input type="text" name="fields[{{ $index }}][key]" value="{{ $field['key'] ?? '' }}" class="bm-form-control field-key" required style="width: 100%;">
                                        </div>
                                        
                                        <div style="flex: 1.5;">
                                            <small style="color:#72777c; font-weight:bold; display:block; margin-bottom:4px;">Loại dữ liệu (Type)</small>
                                            <select name="fields[{{ $index }}][type]" class="bm-form-control field-type" style="width: 100%;">
                                                <option value="text" {{ $fieldType == 'text' ? 'selected' : '' }}>Văn bản ngắn (Text)</option>
                                                <option value="textarea" {{ $fieldType == 'textarea' ? 'selected' : '' }}>Văn bản dài (Textarea)</option>
                                                <option value="editor" {{ $fieldType == 'editor' ? 'selected' : '' }}>Trình soạn thảo (WYSIWYG)</option>
                                                <option value="image" {{ $fieldType == 'image' ? 'selected' : '' }}>Hình ảnh (Image)</option>
                                                <option value="link" {{ $fieldType == 'link' ? 'selected' : '' }}>Liên kết (Link)</option>
                                                <option value="repeater" {{ $fieldType == 'repeater' ? 'selected' : '' }}>Bộ lặp (Repeater)</option>
                                                <option value="select" {{ $fieldType == 'select' ? 'selected' : '' }}>Select</option>
                                                <option value="tab" {{ $fieldType == 'tab' ? 'selected' : '' }}>Thẻ (Tab)</option>
                                            </select>
                                        </div>
                                        
                                        <div style="align-self: flex-end; margin-bottom: 2px;">
                                            <button type="button" class="btn-remove-field" style="background:#fde8e8; color:#e02424; border:1px solid #f8b4b4; padding: 6px 12px; border-radius: 3px; cursor: pointer;">Xóa</button>
                                        </div>
                                    </div>

                                    <div class="repeater-config-zone" style="display: {{ $fieldType == 'repeater' ? 'block' : 'none' }}; margin-top: 15px; padding-top: 15px; border-top: 1px dashed #ccd0d4; background: #f9f9f9; padding: 10px; border-radius: 4px;">
                                        <p style="margin: 0 0 10px 0; font-weight: bold; color: #2271b1;">Cấu hình các trường con bên trong Repeater:</p>
                                        <ul class="sub-fields-list" style="list-style: none; padding: 0; margin: 0;">
                                            @if($fieldType == 'repeater' && !empty($subFields))
                                                @foreach($subFields as $subIndex => $subField)
                                                    @php
                                                        $subFieldType = $subField['type'] ?? 'text';
                                                        $subEditorMode = $subField['editor_mode'] ?? 'full';
                                                    @endphp
                                                    <li class="sub-field-item-row" style="display: flex; gap: 10px; background: #fff; padding: 8px; margin-bottom: 5px; border: 1px solid #e5e5e5; border-radius: 3px; align-items: center; flex-wrap: wrap;">
                                                        <div style="flex: 2; min-width: 150px;">
                                                            <input type="text" name="fields[{{ $index }}][sub_fields][{{ $subIndex }}][label]" value="{{ $subField['label'] ?? '' }}" class="bm-form-control sub-field-label" required placeholder="Sub Label">
                                                        </div>
                                                        <div style="flex: 2; min-width: 150px;">
                                                            <input type="text" name="fields[{{ $index }}][sub_fields][{{ $subIndex }}][key]" value="{{ $subField['key'] ?? '' }}" class="bm-form-control sub-field-key" required placeholder="Sub Key">
                                                        </div>
                                                        <div style="flex: 1.5; min-width: 120px;">
                                                            <select name="fields[{{ $index }}][sub_fields][{{ $subIndex }}][type]" class="bm-form-control sub-field-type">
                                                                <option value="text" {{ $subFieldType == 'text' ? 'selected' : '' }}>Text</option>
                                                                <option value="textarea" {{ $subFieldType == 'textarea' ? 'selected' : '' }}>Textarea</option>
                                                                <option value="editor" {{ $subFieldType == 'editor' ? 'selected' : '' }}>Editor (WYSIWYG)</option>
                                                                <option value="image" {{ $subFieldType == 'image' ? 'selected' : '' }}>Image</option>
                                                                <option value="link" {{ $subFieldType == 'link' ? 'selected' : '' }}>Link</option>
                                                            </select>
                                                        </div>
                                                        <div class="sub-editor-config" style="display: {{ $subFieldType == 'editor' ? 'block' : 'none' }}; flex: 1.5; min-width: 130px;">
                                                            <select name="fields[{{ $index }}][sub_fields][{{ $subIndex }}][editor_mode]" class="bm-form-control sub-editor-mode">
                                                                <option value="full" {{ $subEditorMode == 'full' ? 'selected' : '' }}>Đầy đủ (Full)</option>
                                                                <option value="short" {{ $subEditorMode == 'short' ? 'selected' : '' }}>Rút gọn (Short)</option>
                                                            </select>
                                                        </div>
                                                        <button type="button" class="btn-remove-sub-field" style="background: #fff; color: #cc0000; border: 1px solid #cc0000; padding: 4px 8px; border-radius: 3px; cursor: pointer;">Xóa</button>
                                                    </li>
                                                @endforeach
                                            @endif
                                        </ul>
                                        <button type="button" class="btn-add-sub-field bm-btn-submit" style="margin-top: 5px;">+ Thêm trường con</button>
                                    </div>

                                    <div class="tab-config-zone" style="display: {{ $fieldType == 'tab' ? 'block' : 'none' }}; margin-top: 15px; padding-top: 15px; border-top: 1px dashed #ccd0d4; background: #fdf6ec; padding: 12px; border-radius: 4px;">
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <span style="font-weight: bold; color: #b78103;">Vị trí Tab (Placement):</span>
                                            <label style="cursor: pointer; display: flex; align-items: center; gap: 5px;">
                                                <input type="radio" name="fields[{{ $index }}][placement]" value="top" class="tab-placement-radio" {{ $placement == 'top' ? 'checked' : '' }}> Trên (Top)
                                            </label>
                                            <label style="cursor: pointer; display: flex; align-items: center; gap: 5px;">
                                                <input type="radio" name="fields[{{ $index }}][placement]" value="left" class="tab-placement-radio" {{ $placement == 'left' ? 'checked' : '' }}> Bên trái (Left)
                                            </label>
                                        </div>
                                    </div>

                                    @php
                                        $fieldPostType = $field['post_type'] ?? 'custom';
                                    @endphp
                                    <div class="select-config-zone" style="display: {{ $fieldType == 'select' ? 'block' : 'none' }}; margin-top: 15px; padding-top: 15px; border-top: 1px dashed #ccd0d4; background: #eef7ed; padding: 12px; border-radius: 4px;">
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <span style="font-weight: bold; color: #1e7e34;">Nguồn dữ liệu Post Type:</span>
                                            <select name="fields[{{ $index }}][post_type]" class="bm-form-control field-post-type" style="width: auto; min-width: 200px;">
                                                <option value="custom" {{ $fieldPostType == 'custom' ? 'selected' : '' }}>-- Giá trị tĩnh cố định --</option>
                                                <option value="page" {{ $fieldPostType == 'page' ? 'selected' : '' }}>Trang (Page)</option>
                                                <option value="post" {{ $fieldPostType == 'post' ? 'selected' : '' }}>Bài viết (Post)</option>
                                                <option value="post_category" {{ $fieldPostType == 'post_category' ? 'selected' : '' }}>Danh mục Bài viết (Post Category)</option>
                                            </select>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <div style="margin-top: 15px; border-top: 1px dashed #ccd0d4; padding-top: 15px; text-align: right;">
                            <button type="button" id="btn-add-field" class="bm-btn-submit">
                                + Thêm trường mới (Add Field)
                            </button>
                        </div>
                    </div>
                </td>
            </tr>

            <tr>
                <th scope="row"><label for="status">Trạng thái</label></th>
                <td>
                    <select name="status" id="status" class="bm-form-control">
                        <option value="1" {{ $acf->status == 1 ? 'selected' : '' }}>Kích hoạt (Active)</option>
                        <option value="0" {{ $acf->status == 0 ? 'selected' : '' }}>Tạm ngưng (Deactivate)</option>
                    </select>
                </td>
            </tr>
        </table>
        <button type="submit" class="bm-btn-submit" style="margin-top: 15px;">Cập nhật cấu hình</button>
    </form>
</div>

<template id="field-row-template">
    <li class="field-item-row" draggable="true" style="background: #fff; border: 1px solid #dcdcde; padding: 15px; margin-bottom: 15px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); transition: all 0.2s;">
        <div style="display: flex; align-items: center; gap: 15px;">
            <span class="sort-handle" style="cursor: move; color: #a7aaad; font-size: 18px; user-select: none;">&#x2630;</span>
            
            <div style="flex: 2;">
                <small style="color:#72777c; font-weight:bold; display:block; margin-bottom:4px;">Nhãn hiển thị (Label)</small>
                <input type="text" name="fields[__INDEX__][label]" class="bm-form-control field-label" required placeholder="Ví dụ: Banner Slider" style="width: 100%;">
            </div>
            
            <div style="flex: 2;">
                <small style="color:#72777c; font-weight:bold; display:block; margin-bottom:4px;">Từ khóa biến (Key/Name)</small>
                <input type="text" name="fields[__INDEX__][key]" class="bm-form-control field-key" required placeholder="Ví dụ: gallery" style="width: 100%;">
            </div>
            
            <div style="flex: 1.5;">
                <small style="color:#72777c; font-weight:bold; display:block; margin-bottom:4px;">Loại dữ liệu (Type)</small>
                <select name="fields[__INDEX__][type]" class="bm-form-control field-type" style="width: 100%;">
                    <option value="text">Văn bản ngắn (Text)</option>
                    <option value="textarea">Văn bản dài (Textarea)</option>
                    <option value="editor">Trình soạn thảo (WYSIWYG)</option>
                    <option value="image">Hình ảnh (Image)</option>
                    <option value="link">Liên kết (Link)</option>
                    <option value="repeater">Bộ lặp (Repeater)</option>
                    <option value="select">Select</option>
                    <option value="tab">Thẻ (Tab)</option>
                </select>
            </div>
            
            <div style="align-self: flex-end; margin-bottom: 2px;">
                <button type="button" class="btn-remove-field" style="background:#fde8e8; color:#e02424; border:1px solid #f8b4b4; padding: 6px 12px; border-radius: 3px; cursor: pointer;">Xóa</button>
            </div>
        </div>

        <div class="repeater-config-zone" style="display: none; margin-top: 15px; padding-top: 15px; border-top: 1px dashed #ccd0d4; background: #f9f9f9; padding: 10px; border-radius: 4px;">
            <p style="margin: 0 0 10px 0; font-weight: bold; color: #2271b1;">Cấu hình các trường con bên trong Repeater:</p>
            <ul class="sub-fields-list" style="list-style: none; padding: 0; margin: 0;"></ul>
            <button type="button" class="btn-add-sub-field bm-btn-submit" style="margin-top: 5px;">+ Thêm trường con</button>
        </div>

        <div class="tab-config-zone" style="display: none; margin-top: 15px; padding-top: 15px; border-top: 1px dashed #ccd0d4; background: #fdf6ec; padding: 12px; border-radius: 4px;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <span style="font-weight: bold; color: #b78103;">Vị trí Tab (Placement):</span>
                <label style="cursor: pointer; display: flex; align-items: center; gap: 5px;">
                    <input type="radio" name="fields[__INDEX__][placement]" value="top" class="tab-placement-radio" checked> Trên (Top)
                </label>
                <label style="cursor: pointer; display: flex; align-items: center; gap: 5px;">
                    <input type="radio" name="fields[__INDEX__][placement]" value="left" class="tab-placement-radio"> Bên trái (Left)
                </label>
            </div>
        </div>

        <div class="select-config-zone" style="display: none; margin-top: 15px; padding-top: 15px; border-top: 1px dashed #ccd0d4; background: #eef7ed; padding: 12px; border-radius: 4px;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <span style="font-weight: bold; color: #1e7e34;">Nguồn dữ liệu Post Type:</span>
                <select name="fields[__INDEX__][post_type]" class="bm-form-control field-post-type" style="width: auto; min-width: 200px;">
                    <option value="custom">-- Giá trị tĩnh cố định --</option>
                    <option value="page">Trang (Page)</option>
                    <option value="post">Bài viết (Post)</option>
                    <option value="post_category">Danh mục Bài viết (Post Category)</option>
                </select>
                <small style="color: #666;">(Nếu chọn Post Type, select ngoài view sẽ tự động load data tương ứng)</small>
            </div>
        </div>
    </li>
</template>

<template id="sub-field-row-template">
    <li class="sub-field-item-row" style="display: flex; gap: 10px; background: #fff; padding: 8px; margin-bottom: 5px; border: 1px solid #e5e5e5; border-radius: 3px; align-items: center; flex-wrap: wrap;">
        <div style="flex: 2; min-width: 150px;">
            <input type="text" name="fields[__PARENT_INDEX__][sub_fields][__SUB_INDEX__][label]" class="bm-form-control sub-field-label" required placeholder="Sub Label (Ví dụ: Nội dung)">
        </div>
        <div style="flex: 2; min-width: 150px;">
            <input type="text" name="fields[__PARENT_INDEX__][sub_fields][__SUB_INDEX__][key]" class="bm-form-control sub-field-key" required placeholder="Sub Key (Ví dụ: content)">
        </div>
        <div style="flex: 1.5; min-width: 120px;">
            <select name="fields[__PARENT_INDEX__][sub_fields][__SUB_INDEX__][type]" class="bm-form-control sub-field-type">
                <option value="text">Text</option>
                <option value="textarea">Textarea</option>
                <option value="editor">Editor (WYSIWYG)</option>
                <option value="image">Image</option>
                <option value="link">Link</option>
            </select>
        </div>
        <div class="sub-editor-config" style="display: none; flex: 1.5; min-width: 130px;">
            <select name="fields[__PARENT_INDEX__][sub_fields][__SUB_INDEX__][editor_mode]" class="bm-form-control sub-editor-mode">
                <option value="full">Đầy đủ (Full)</option>
                <option value="short">Rút gọn (Short)</option>
            </select>
        </div>
        <button type="button" class="btn-remove-sub-field" style="background: #fff; color: #cc0000; border: 1px solid #cc0000; padding: 4px 8px; border-radius: 3px; cursor: pointer;">Xóa</button>
    </li>
</template>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fieldsList = document.getElementById('acf-fields-list');
    const btnAddField = document.getElementById('btn-add-field');
    const templateRow = document.getElementById('field-row-template');

    let fieldIndex = fieldsList.querySelectorAll('.field-item-row').length;

    // --- 1. KHỞI TẠO SORTABLEJS CHO DANH SÁCH CHA ---
    if (fieldsList) {
        Sortable.create(fieldsList, {
            animation: 150,
            handle: '.sort-handle', // Sử dụng handle có sẵn trong code của bạn
            direction: 'vertical',
            ghostClass: 'sortable-ghost', // Class tạo hiệu ứng mờ tại vị trí cũ khi kéo
            onEnd: function () {
                // Tự động sắp xếp lại index sau khi kết thúc kéo thả
                reIndexFields();
            },
        });
    }

    // --- 2. THÊM TRƯỜNG MỚI (PARENT) ---
    btnAddField.addEventListener('click', function() {
        let html = templateRow.innerHTML.replace(/__INDEX__/g, fieldIndex);
        let div = document.createElement('div');
        div.innerHTML = html.trim();
        let newRow = div.firstChild;

        fieldsList.appendChild(newRow);
        fieldIndex++;
    });

    // --- 3. XÓA TRƯỜNG (PARENT) ---
    fieldsList.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-remove-field')) {
            if (confirm('Bạn chắc chắn muốn bỏ trường này?')) {
                e.target.closest('.field-item-row').remove();
                reIndexFields();
            }
        }
    });

    // --- 4. TỰ ĐỘNG TẠO KEY TỪ LABEL (CẢ CHA LẪN CON) ---
    fieldsList.addEventListener('blur', function(e) {
        if (e.target.classList.contains('field-label')) {
            let row = e.target.closest('.field-item-row');
            let keyInput = row.querySelector('.field-key');
            if (keyInput && keyInput.value.trim() === '') {
                keyInput.value = convertToSlug(e.target.value);
            }
        }
        if (e.target.classList.contains('sub-field-label')) {
            let subRow = e.target.closest('.sub-field-item-row');
            let subKeyInput = subRow.querySelector('.sub-field-key');
            if (subKeyInput && subKeyInput.value.trim() === '') {
                subKeyInput.value = convertToSlug(e.target.value);
            }
        }
    }, true);

    // --- 5. ĐỒNG BỘ CHUẨN ĐÚNG INDEX CHO BACKEND ---
    function reIndexFields() {
        const rows = fieldsList.querySelectorAll('.field-item-row');
        rows.forEach((row, index) => {
            row.querySelector('.field-label').setAttribute('name', `fields[${index}][label]`);
            row.querySelector('.field-key').setAttribute('name', `fields[${index}][key]`);
            row.querySelector('.field-type').setAttribute('name', `fields[${index}][type]`);
            row.querySelector('.field-post-type')?.setAttribute('name', `fields[${index}][post_type]`);

            // Đồng bộ lại name attribute cho radio placement của tab
            const placementRadios = row.querySelectorAll('.tab-placement-radio');
            placementRadios.forEach(radio => {
                radio.setAttribute('name', `fields[${index}][placement]`);
            });
            
            // Cập nhật chuẩn index cho các trường con đang có mặt bên trong (nếu là repeater)
            const subRows = row.querySelectorAll('.sub-field-item-row');
            subRows.forEach((subRow, subIndex) => {
                subRow.querySelector('.sub-field-label').setAttribute('name', `fields[${index}][sub_fields][${subIndex}][label]`);
                subRow.querySelector('.sub-field-key').setAttribute('name', `fields[${index}][sub_fields][${subIndex}][key]`);
                subRow.querySelector('.sub-field-type').setAttribute('name', `fields[${index}][sub_fields][${subIndex}][type]`);
                
                // Đồng bộ thuộc tính name cho cả select editor_mode của sub field
                subRow.querySelector('.sub-editor-mode')?.setAttribute('name', `fields[${index}][sub_fields][${subIndex}][editor_mode]`);
            });
        });
        fieldIndex = rows.length;
    }

    // --- 6. HÀM CHUYỂN SLUG ---
    function convertToSlug(str) {
        return str.toLowerCase()
            .replace(/á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ/g, 'a')
            .replace(/é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ/g, 'e')
            .replace(/í|ì|ỉ|ĩ|ị/g, 'i')
            .replace(/ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ/g, 'o')
            .replace(/ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự/g, 'u')
            .replace(/ý|ỳ|ỷ|ỹ|ỵ/g, 'y')
            .replace(/đ/g, 'd')
            .replace(/[^a-z0-9\s_]/g, '')
            .replace(/[\s-]+/g, '_');
    }

    // --- 7. BẬT/TẮT VÙNG CẤU HÌNH TRƯỜNG CHA ---
    fieldsList.addEventListener('change', function(e) {
        if (e.target.classList.contains('field-type')) {
            let row = e.target.closest('.field-item-row');
            let repeaterZone = row.querySelector('.repeater-config-zone');
            let tabZone = row.querySelector('.tab-config-zone');
            let selectZone = row.querySelector('.select-config-zone');
            
            repeaterZone.style.display = 'none';
            tabZone.style.display = 'none';
            if(selectZone) selectZone.style.display = 'none';

            if (e.target.value === 'repeater') {
                repeaterZone.style.display = 'block';
            } else if (e.target.value === 'tab') {
                tabZone.style.display = 'block';
            } else if (e.target.value === 'select') {
                if(selectZone) selectZone.style.display = 'block';
            }
        }

        // --- 8. LOGIC MỚI: BẬT/TẮT OPTION CHO EDITOR CON (SUB FIELD) ---
        if (e.target.classList.contains('sub-field-type')) {
            let subRow = e.target.closest('.sub-field-item-row');
            let editorConfigZone = subRow.querySelector('.sub-editor-config');
            if (editorConfigZone) {
                if (e.target.value === 'editor') {
                    editorConfigZone.style.display = 'block';
                } else {
                    editorConfigZone.style.display = 'none';
                }
            }
        }
    });

    // --- 9. QUẢN LÝ THÊM/XÓA TRƯỜNG CON TRONG REPEATER ---
    fieldsList.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-add-sub-field')) {
            let row = e.target.closest('.field-item-row');
            let subList = row.querySelector('.sub-fields-list');
            
            let allParentRows = Array.from(document.querySelectorAll('#acf-fields-list > .field-item-row'));
            let parentIndex = allParentRows.indexOf(row);
            let subIndex = subList.querySelectorAll('.sub-field-item-row').length;

            let templateHtml = document.getElementById('sub-field-row-template').innerHTML;
            let html = templateHtml.replace(/__PARENT_INDEX__/g, parentIndex).replace(/__SUB_INDEX__/g, subIndex);
            
            let div = document.createElement('div');
            div.innerHTML = html.trim();
            subList.appendChild(div.firstChild);
        }

        // Xóa trường con + Cập nhật lại index chuẩn
        if (e.target.classList.contains('btn-remove-sub-field')) {
            if (confirm('Bạn chắc chắn muốn bỏ trường con này?')) {
                let subRow = e.target.closest('.sub-field-item-row');
                subRow.remove();
                reIndexFields(); 
            }
        }
    });
});
</script>
@endsection