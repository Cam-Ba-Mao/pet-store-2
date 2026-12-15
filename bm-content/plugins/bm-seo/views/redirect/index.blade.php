@extends('admin::layouts.admin_layout')
@section('title', 'Chuyển hướng URL')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Chuyển hướng URL</h1>
        <a class="bm-btn" href="{{ admin_url(TAXONOMY.'/redirects', 'create') }}">Thêm mới</a>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form action="{{ admin_url(TAXONOMY.'/redirects') }}" name="manage" method="POST">
            @csrf
            <input type="hidden" name="action" value="">
            <div class="posts-filter">
                @php 
                    $views = apply_filters('views_edit-redirect') ?: []; 
                @endphp
                <ul class="subsubsub">
                    @php foreach($views as $key => $view) : @endphp
                    <li class="{{ $key }}">{!! $view !!}</li>
                    @php endforeach @endphp
                
                </ul>
                <div class="search-box">
                    <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}">
                    <input class="bm-btn" type="submit" name="search" value="Tìm kiếm">
                </div>
            </div>
            {{ admin_table_list($data, [
                'no_items_text' => __('bm-seo::messages.no_items')
            ]) }}
        </form>
        @foreach($data as $row)
        <form id="delete-form-{{ $row->id }}" 
            action="{{ admin_url(TAXONOMY.'/redirects', 'delete', $row->id) }}" 
            method="POST" style="display: none;">
            @csrf
            @method('DELETE')
        </form>   
        @endforeach
    </div>
@endsection