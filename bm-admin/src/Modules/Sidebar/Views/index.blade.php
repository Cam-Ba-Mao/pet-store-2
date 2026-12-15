@extends('admin::layouts.admin_layout')
@section('title', 'Menu Admin')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Menu Admin</h1>
        <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'create') }}">Thêm mới</a>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form action="{{ admin_url(TAXONOMY); }}" method="POST">
            @csrf
            <input type="hidden" name="action" value="">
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