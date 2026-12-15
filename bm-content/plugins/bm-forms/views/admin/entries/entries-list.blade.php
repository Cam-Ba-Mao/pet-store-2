@extends('admin::layouts.admin_layout')
@section('title', 'Entries của form: ' . $form->title)
@section('content')
<div class="bm-admin-title">
    <h1>Entries của form: {{ $form->title }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(SCREEN_ID, 'index', $form->id) }}" name="manage" method="POST">
        @csrf
        <input type="hidden" name="action" value="">
        <input type="hidden" name="id" value="{{ $form->id }}">
        <div class="posts-filter">
            @php 
                $views = apply_filters('views_edit-' . SCREEN_ID) ?: []; 
            @endphp
            <ul class="subsubsub">
                @foreach($views as $key => $view)
                    <li class="{{ $key }}">{!! $view !!}</li>
                @endforeach
            </ul>
            <div class="search-box" id="search-box">
                <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}"
                    placeholder="Tìm kiếm entry ...">
                <input class="bm-btn" type="submit" name="search" value="Tìm kiếm">
            </div>
        </div>

        {{-- Helper Render Table List tự động gọi Hook --}}
        {{ admin_table_list($entries, [
            'no_items_text' => 'Chưa có entry nào cho form này.'
        ]) }}
    </form>

    {{-- Forms ẩn phục vụ thao tác Xóa riêng lẻ từng Entry --}}
    @foreach($entries as $row)
        <form id="delete-form-{{ $row->id }}" 
            action="{{ admin_url(TAXONOMY, 'entries/delete/' . $row->id) }}" 
            method="POST" style="display: none;">
            @csrf
            @method('DELETE')
        </form>   
    @endforeach
</div>
@endsection