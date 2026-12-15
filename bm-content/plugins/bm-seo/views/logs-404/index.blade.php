@extends('admin::layouts.admin_layout')
@section('title', 'Nhật ký lỗi 404')

@section('content')
    <div class="bm-admin-title"> 
        <h1>Nhật ký lỗi 404</h1>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form action="{{ admin_url(TAXONOMY.'/logs-404') }}" name="manage" method="POST">
            @csrf
            <input type="hidden" name="action" value="">
            <div class="posts-filter">
                @php 
                    $views = apply_filters('views_edit-logs-404') ?: []; 
                @endphp
                <ul class="subsubsub">
                    @foreach($views as $key => $view)
                        <li class="{{ $key }}">{!! $view !!}</li>
                    @endforeach
                </ul>
                <div class="search-box">
                    <input class="bm-form-control" type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm kiếm URL, IP...">
                    <input class="bm-btn" type="submit" name="search" value="Tìm kiếm">
                </div>
            </div>

            {{-- Gọi helper admin_table_list tương tự Redirect --}}
            {{ admin_table_list($data, [
                'no_items_text' => __('bm-seo::messages.no_items')
            ]) }}
        </form>

        {{-- Form ẩn thực thi các action dòng --}}
        @foreach($data as $row)
            <form id="delete-form-{{ $row->id }}" 
                action="{{ admin_url(TAXONOMY.'/logs-404', 'delete', $row->id) }}" 
                method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>   

            <form id="convert-form-{{ $row->id }}" 
                action="{{ admin_url(TAXONOMY.'/logs-404', 'convert', $row->id) }}" 
                method="POST" style="display: none;">
                @csrf
            </form> 
        @endforeach
    </div>
@endsection