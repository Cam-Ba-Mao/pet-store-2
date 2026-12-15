@extends('admin::layouts.admin_layout')
@section('title', 'Bài viết')
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('post::post.Bài viết') }}</h1>
    <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'create') }}">{{ __('post::post.Thêm Bài Viết') }}</a>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'index', request()->query()) }}" method="POST">
        @csrf
        <input type="hidden" name="action" value="">
        <div class="posts-filter">
            @php 
                $views = apply_filters('views_edit-post') ?: []; 
            @endphp
            <ul class="subsubsub">
                @php foreach($views as $key => $view) : @endphp
                <li class="{{ $key }}">{!! $view !!}</li>
                @php endforeach @endphp
             
            </ul>
            <div class="search-box" id="search-box">
                <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}">
                <input class="bm-btn" type="submit" name="search" value="{{ __('post::post.Tìm các bài viết') }}">
            </div>
        </div>
        {{ admin_table_list($data) }}

    </form>
    @foreach($data as $row)
    <form id="delete-form-{{ $row->id }}" 
        action="{{ admin_url(TAXONOMY, 'delete', $row->id) }}{{ request('status') === 'trash' ? '?status=trash' : '' }}" 
        method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>   
    @endforeach
</div>
<style>
    .post-lock-info {
        display: flex;
        align-items: center;
        gap: 4px;
        color: #d63384;
    }
    .title-link-edit.text-muted {
        pointer-events: none;
        opacity: 0.6;
    }
</style>
@endsection