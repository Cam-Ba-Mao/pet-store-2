@extends('admin::layouts.admin_layout')
@section('title', 'Ngôn ngữ')
@section('content')
<div class="bm-admin-title">
    <h1>Ngôn ngữ</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <div class="bm-row"> 
        <div class="bm-column">
            <h3 style="font-weight: 500; font-size: 16px; margin-bottom: 1rem;">Thêm ngôn ngữ mới</h3>
            <form method="POST" action="{{ admin_url(TAXONOMY, 'store') }}">
                @csrf
                <div class="bm-field-container">
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="name">Tên ngôn ngữ</label>
                        <input class="bm-form-control" type="text" name="name" value="" id="name">
                        <p class="bm-description">Tên được hiển thị trên trang web của bạn như thế nào (ví dụ: Tiếng Anh).</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="code">Mã ngôn ngữ</label>
                        <input class="bm-form-control" type="text" name="code" value="" id="code">
                        <p class="bm-description">Mã ngôn ngữ - ưu tiên 2 chữ cái ISO 639-1 (ví dụ: en)</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="lang_locale">Vùng miền</label>
                        <input class="bm-form-control" type="text" name="locale" value="" id="lang_locale">
                        <p class="bm-description">Vùng miền cho ngôn ngữ (ví dụ: en_US).</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="flag_list">Icon</label>
                        <select class="bm-form-control flag_list" name="icon" id="flag_list">
                            <option value="" disabled selected>-- Chọn cờ --</option>
                            @foreach(getFlagList() as $language)
                            <option value="{{ $language->icon }}" data-lang-img="{{ plugin_url('bm-lang/assets/images/flags/').$language->icon }}">{{ $language->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="status">Trạng thái</label>
                        <label class="switch">
                            <input id="status" type="checkbox" name="status" value="1" checked>
                            <span class="slider round"></span>
                        </label>
                        <p class="bm-description">Bật tắt ngôn ngữ bên ngoài giao diện khách</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="is_default">Đặt làm ngôn ngữ gốc</label>
                        <label class="switch">
                            <input id="is_default" type="checkbox" name="is_default" value="1">
                            <span class="slider round"></span>
                        </label>
                    </div>
                    <!-- End div.bm-form-field-->
                </div>
                <div class="bm-submit-container">
                    <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">Thêm ngôn ngữ</button>
                </div>
            </form>
        </div>
        <div class="bm-column">
            <form action="{{ admin_url(TAXONOMY) }}" name="manage" method="POST">
                @csrf
                <input type="hidden" name="action" value="">
                <div class="posts-filter">
                    <div class="search-box">
                        <input class="bm-form-control" type="text" name="keyword" value="">
                        <input class="bm-btn" type="submit" name="search" value="Tìm ngôn ngữ">
                    </div>
                </div>
                {{ admin_table_list($languages) }}
            </form>
            @foreach($languages as $language)
            <form id="delete-form-{{ $language->id }}" 
                action="{{ admin_url(TAXONOMY, 'delete', $language->id) }}" 
                method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>
            @endforeach
        </div>
    </div>
</div>
@endsection