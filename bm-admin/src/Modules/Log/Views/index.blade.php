@extends('admin::layouts.admin_layout')
@section('title', 'Nhật ký quản trị')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Nhật ký quản trị</h1>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <div class="metabox" id="log-filter">
            <div class="metabox__header">
                <h3>Bộc lọc tìm kiếm</h3>
                <div class="metabox__actions">
                    <div class="metabox__btn down"></div>
                </div>
            </div>
            <div class="metabox__inside">
                <form class="search-form" action="{{ admin_url(TAXONOMY) }}" method="POST" accept-charset="utf-8">
                    @csrf
                    <div class="bm-field-log">
                        <label class="bm-field-label" for="date_from">Từ ngày</label>
                        <div class="input-group">
                            <input type="text" name="date_from" value="{{ request('date_from') }}" id="date_from" class="bm-form-control initDatepicker">
                            <label for="date_from" class="input-group-addon">
                                <i class="fa-regular fa-calendar-days"></i>
                            </label>
                        </div>
                    </div>
                    <div class="bm-field-log">
                        <label for="date_to">Đến ngày</label>
                        <div class="input-group">
                            <input type="text" name="date_to" value="{{ request('date_to') }}" id="date_to" class="bm-form-control initDatepicker">
                            <label for="date_to" class="input-group-addon">
                                <i class="fa-regular fa-calendar-days"></i>
                            </label>
                        </div>
                    </div>
                    <div class="bm-field-log">
                        <label class="bm-field-label" for="keyword">Từ khóa</label>
                        <div style="display: inline-flex; align-items: center; gap: 4px;">
                            <input type="text" name="keyword" value="{{ request('keyword') }}" id="keyword" autocomplete="off" class="text-search bm-form-control">                            
                            <select name="search" id="search" class="bm-form-control">
                                <option value="action" {{ request('search') == 'action' ? 'selected' : '' }}>Hành động</option>
                                <option value="cat" {{ request('search') == 'cat' ? 'selected' : '' }}>Trang</option>
                                <option value="pid" {{ request('search') == 'pid' ? 'selected' : '' }}>Name/ID</option>
                                <option value="ip" {{ request('search') == 'ip' ? 'selected' : '' }}>Địa chỉ IP</option>
                            </select>
                            <button type="submit" class="btn-search bm-btn">Tìm log</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <form action="{{ admin_url(TAXONOMY); }}" method="POST">
            @csrf
            <input type="hidden" name="action" value="">
            {{ admin_table_list($data) }}
        </form>
        @foreach($data as $row)
        <form id="delete-form-{{ $row->id }}" 
            action="{{ admin_url(TAXONOMY, 'delete', $row->id) }}" 
            method="POST" style="display: none;">
            @csrf
            @method('DELETE')
        </form>   
        @endforeach
    </div>
@endsection