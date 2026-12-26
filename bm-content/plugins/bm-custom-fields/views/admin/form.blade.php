@extends('admin::layouts.admin_layout')
@section('title', $group->id ? 'Sửa nhóm trường' : 'Thêm nhóm trường')
@section('content')
<form id="acf-form" class="acf-form" action="{{ $group->id ? admin_url(TAXONOMY, 'update', $group->id) : admin_url(TAXONOMY, 'store') }}" method="POST">
    @csrf
    <div class="acf-headerbar">
        <h1>{{ $group->id ? 'Sửa nhóm trường' : 'Thêm nhóm trường' }}</h1>
        <input type="text" name="title" class="acf-input" value="{{ $group->title }}" required placeholder="Tên nhóm trường" aria-label="Tên nhóm trường">
        <div class="acf-headerbar__actions">
            <button type="button" class="acf-btn" data-action="add"><i class="fa-solid fa-plus"></i> Thêm trường</button>
            <button type="submit" class="acf-btn is-primary">Lưu thay đổi</button>
        </div>
    </div>

    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}

        <div class="bm-accordion acf-box">
            <div class="bm-accordion-item expanded">
                <div class="bm-accordion-header">
                    <h2><i class="fa-solid fa-puzzle-piece"></i> Các trường</h2>
                    <span class="icon angle-up"></span>
                </div>
                <div class="bm-accordion-content show">
                    @include('bm-custom-fields::admin.builder._list', ['list' => $fields, 'path' => 'fields', 'isSub' => false])
                </div>
            </div>
        </div>

        <div class="bm-accordion acf-box">
            <div class="bm-accordion-item expanded">
                <div class="bm-accordion-header">
                    <h2><i class="fa-solid fa-gear"></i> Cài đặt</h2>
                    <span class="icon angle-up"></span>
                </div>
                <div class="bm-accordion-content show">
                    <div class="acf-tabs" data-tabs>
                        <ul class="bm-tabs">
                            <li class="bm-tab active" data-tab-target="#acf-group-location">Vị trí hiển thị</li>
                            <li class="bm-tab" data-tab-target="#acf-group-settings">Cài đặt nhóm</li>
                        </ul>
                        <div class="bm-tab-content">
                            <div id="acf-group-location" data-tab-content class="show fade-in">
                                <div class="acf-setting">
                                    <label for="template">Hiện nhóm trường này ở</label>
                                    <select data-bm-select-init="1" name="template" id="template" class="acf-input" required>
                                        <option value="">-- Chọn nơi áp dụng --</option>
                                        @foreach ($templates as $label => $items)
                                        <optgroup label="{{ $label }}">
                                            @foreach ($items as $path => $name)
                                            <option value="{{ $path }}" {{ $group->field_type === $path ? 'selected' : '' }}>{{ $name }}{{ !str_contains($path, '/') || str_starts_with($path, 'option_page/') || $name === $path ? '' : " ($path)" }}</option>
                                            @endforeach
                                        </optgroup>
                                        @endforeach
                                    </select>
                                    <p>Mỗi nơi chỉ có một nhóm trường đang bật.</p>
                                </div>
                            </div>
                            <div id="acf-group-settings" data-tab-content>
                                <div class="acf-setting">
                                    <span class="acf-setting__label">Đang bật</span>
                                    <input type="hidden" name="status" value="0">
                                    <label class="switch">
                                        <input type="checkbox" name="status" value="1" {{ $group->status === 1 ? 'checked' : '' }}>
                                        <span class="slider round"></span>
                                    </label>
                                    <p>Tắt đi thì nhóm không hiện khi nhập nội dung, dữ liệu đã lưu vẫn còn.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- Mẫu để builder.js thêm trường mới --}}
<template id="acf-field-template">@include('bm-custom-fields::admin.builder._field', ['path' => 'fields.0', 'field' => [], 'isSub' => false])</template>
<template id="acf-sub-field-template">@include('bm-custom-fields::admin.builder._field', ['path' => 'fields.0.sub_fields.0', 'field' => [], 'isSub' => true])</template>
<template id="acf-rule-template">@include('bm-custom-fields::admin.builder._rule', ['ruleName' => '', 'rule' => []])</template>

{{-- Bảng chọn loại trường --}}
<div class="bm-modal acf-types" id="acf-types-modal">
    <div class="bm-modal-dialog">
        <div class="bm-modal-content modal-scrollable">
            <div class="bm-modal-head">
                <h3>Chọn loại trường</h3>
                <button type="button" class="bm-modal-close" aria-label="Đóng"><div class="bm-modal-close__icon"></div></button>
            </div>
            <div class="bm-modal-body">
                @foreach (\BmContent\Plugins\BmCustomFields\Classes\Fields::TYPES as $value => $label)
                <button type="button" data-type="{{ $value }}"><i class="fa-solid {{ \BmContent\Plugins\BmCustomFields\Classes\Fields::ICONS[$value] }}"></i>{{ $label }}</button>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
