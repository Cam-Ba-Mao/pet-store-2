@extends('admin::layouts.admin_layout')
@section('title', 'Đơn hàng')
@section('content')
<div class="bm-admin-title"> 
    <h1>Đơn hàng</h1>
    {{-- <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'create') }}">Thêm mới</a> --}}
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'index') }}" name="manage" method="POST" accept-charset="utf-8">
        @csrf
        <input type="hidden" name="action" value="">
        <div class="posts-filter">
            @php 
                $views = apply_filters('views_edit-order') ?: []; 
            @endphp
            <ul class="subsubsub">
                @php foreach($views as $key => $view) : @endphp
                <li class="{{ $key }}">{!! $view !!}</li>
                @php endforeach @endphp
             
            </ul>
            <div class="search-box" id="search-box">
                <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}">
                <input class="bm-btn" type="submit" name="search" value="Tìm đơn hàng">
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