@extends('admin::layouts.admin_layout')
@section('title', 'Menu')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Menus</h1>
        <a href="{{ admin_url(TAXONOMY, 'create') . '?' . http_build_query(['lang' => request('lang', 'vi'), 'location' => request('location', 'header')]) }}" class="bm-btn">
            Thêm mới
        </a>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form action="{{ admin_url(TAXONOMY); }}" method="POST" name="manage">
            @csrf
            <input type="hidden" name="action" value="">
            <div class="posts-filter">               
                <ul class="subsubsub">
                </ul>
                <div class="search-box" id="search-box">
                    <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}">
                    <input class="bm-btn" type="submit" name="search" value="Tìm Menu">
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