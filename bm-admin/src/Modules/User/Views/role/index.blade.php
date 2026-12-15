@extends('admin::layouts.admin_layout')
@section('title', 'Nhóm thành viên')
@section('content')
<div class="bm-admin-title"> 
    <h1>Nhóm thành viên</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <div class="bm-row"> 
        <div class="bm-column">
            <h3 style="font-weight: 500; font-size: 16px; margin-bottom: 1rem;">Thêm mới</h3>
            <form method="GET" action="{{ admin_url(TAXONOMY, 'store') }}">
                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="role_name">Tên nhóm</label>
                        <div class="bm-form-field__wrap">
                            <input class="bm-form-control" type="text" name="role_name" value="" id="role_name">
                            <p class="bm-description">Tên nhóm (yêu cầu).</p>
                        </div>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="role_key">Vai trò</label>
                        <div class="bm-form-field__wrap">
                            <input class="bm-form-control" type="text" name="role_key" value="" id="role_key">
                            <p class="bm-description">Vai trò (yêu cầu).</p>
                        </div>
                    </div>
                </div>
                <!-- End div.bm-form-field-->
                <div class="bm-submit-container">
                    <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">Thêm vai trò</button>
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
                        <input class="bm-btn" type="submit" name="search" value="Tìm vai trò">
                    </div>
                </div>
                {{ admin_table_list($data) }}
            </form>
            @foreach($data as $role)
            <form id="delete-form-{{ $role->id }}" 
                action="{{ admin_url(TAXONOMY, 'delete', $role->id) }}" 
                method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>
            @endforeach
        </div>
    </div>
</div>
@endsection