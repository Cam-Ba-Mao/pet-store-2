@extends('admin::layouts.admin_layout')
@section('title', 'Thiết lập')
@section('content')
<div class="bm-admin-title">
    <h1>Thiết lập</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'setting') }}" method="post" accept-charset="utf-8">
        @csrf
        <div class="bm-field-container">
            <div class="bm-form-field">
                <label class="bm-field-label" for="hide_default_lang">Ẩn thông tin ngôn ngữ URL cho ngôn ngữ mặc định</label>
                <label class="switch">
                    <input id="hide_default_lang" type="checkbox" name="hide_default_lang" value="1" {{ get_option('hide_default_lang') == 1 ? 'checked' : '' }}>
                    <span class="slider round"></span>
                </label>
            </div>
            <!-- End div.bm-form-field-->
        </div>
        <div class="bm-submit-container">
            <button class="bm-btn-submit" name="submitted" type="submit">Lưu thay đổi</button>
        </div>
    </form>
</div>
@endsection