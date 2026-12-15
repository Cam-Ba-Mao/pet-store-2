@extends('admin::layouts.admin_layout')
@section('title', __('comment::comment.Bình luận'))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('comment::comment.Bình luận') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'index') }}" method="POST">
        @csrf
        <input type="hidden" name="action" value="">
        <div class="posts-filter">
            @include('comment::_subsubsub', [
                'views' => $views ?? (apply_filters('views_edit-comment', []) ?: [])
            ])
            <div class="search-box" id="search-box">
                <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}">
                <input class="bm-btn" type="submit" name="search" value="{{ __('comment::comment.Tìm bình luận') }}">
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
@endsection