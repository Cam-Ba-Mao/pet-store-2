@extends('admin::layouts.admin_layout')
@section('title', 'Cài đặt mã giảm giá')
@section('content')
<div class="bm-admin-title"> 
    <h1>Cài đặt mã giảm giá</h1>
    <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'create') }}">Thêm mới</a>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'index') }}" name="manage" method="POST">
        @csrf
        <input type="hidden" name="action" value="">
        <div class="posts-filter">
            @php 
                $views = apply_filters('views_edit-coupon') ?: []; 
            @endphp
            <ul class="subsubsub">
                @php foreach($views as $key => $view) : @endphp
                <li class="{{ $key }}">{!! $view !!}</li>
                @php endforeach @endphp
            </ul>
            <div class="search-box">
                <input class="bm-form-control text-search" id="keyword" type="text" name="keyword" value="">
                <input class="bm-btn btn-search" type="submit" name="submitted" value="Tìm kiếm">
            </div>
        </div>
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