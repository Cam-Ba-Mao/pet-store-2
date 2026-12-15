@extends('admin::layouts.admin_layout')
@section('title', 'Nhật ký Bảo mật')

@section('content')
    <div class="bm-admin-title"> 
        <h1><i class="fa-solid fa-shield-halved"></i> Nhật ký Bảo mật (Security Logs)</h1>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}

        <form action="{{ admin_url(TAXONOMY, 'index') }}" name="manage" method="POST">
            @csrf
            <input type="hidden" name="action" value="">
            <div class="posts-filter">
                @php 
                    $views = apply_filters('views_edit-'.SCREEN_ID) ?: []; 
                @endphp
                <ul class="subsubsub">
                    @foreach($views as $key => $view)
                        <li class="{{ $key }}">{!! $view !!}</li>
                    @endforeach
                    <li> <a href="{{ admin_url(TAXONOMY, 'blocked-ips') }}"><i class="fa-solid fa-ban"></i> Danh sách IP bị khóa</a></li>
                </ul>
                <div class="search-box">
                    <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm IP, Hành vi, URL...">
                    <input class="bm-btn" type="submit" name="search" value="Tìm kiếm">
                </div>
            </div>

            {{-- Gọi helper admin_table_list để render bảng từ SecurityHook --}}
            {{ admin_table_list($data, [
                'no_items_text' => 'Không có nhật ký vi phạm nào.'
            ]) }}
        </form>

        {{-- Form ẩn để xóa từng dòng log --}}
        @foreach($data as $row)
            <form id="delete-form-{{ $row->id }}" 
                action="{{ admin_url(TAXONOMY, 'logs/delete/' . $row->id) }}" 
                method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>   
        @endforeach
    </div>
@endsection