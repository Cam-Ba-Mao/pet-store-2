@extends('admin::layouts.admin_layout')
@section('title', __('user::user.Tài khoản'))
@section('content')
    <div class="bm-admin-title"> 
        <h1>{{ __('user::user.Tài khoản') }}</h1>
        <a class="bm-btn" href="{{ admin_url('user', 'create') }}">{{ __('user::user.Thêm người dùng') }}</a>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form action="{{ admin_url(TAXONOMY, 'index') }}" name="manage" method="POST">
            @csrf
            <input type="hidden" name="action" value="">
            <div class="posts-filter">
                @php 
                    $views = apply_filters('views_edit-user') ?: []; 
                @endphp
                <ul class="subsubsub">
                    @php foreach($views as $key => $view) : @endphp
                    <li class="{{ $key }}">{!! $view !!}</li>
                    @php endforeach @endphp
                </ul>
                <div class="search-box" id="search-box">
                    <input class="bm-form-control text-search" type="text" name="keyword" value="{{ request('keyword') }}">
                    <input class="bm-btn btn-search" type="submit" name="search" value="{{ __('user::user.Tìm người dùng') }}">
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