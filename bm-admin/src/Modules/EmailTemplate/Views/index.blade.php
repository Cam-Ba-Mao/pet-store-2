@extends('admin::layouts.admin_layout')
@section('title', 'Cài đặt mẫu thư')
@section('content')
@php
    $columns = [
        'checkbox' => '<input type="checkbox" name="checkall" value="">',
        'title' => 'Tiêu đề',
        'name' => 'Name',
        'action' => 'Hành động',
    ];
    $sortable_columns = [
        'title' => 'title',
        'name' => 'name',
    ];
    $order = request()->get('order', 'asc');
@endphp
<div class="bm-admin-title"> 
    <h1>Cài đặt mẫu thư</h1>
    <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'create') }}">Thêm mới</a>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'index') }}" name="manage" method="POST">
        @csrf
        <input type="hidden" name="action" value="">
        <div class="posts-filter">
            @php 
                $views = apply_filters('views_edit-templates') ?: []; 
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