@extends('admin::layouts.admin_layout')
@section('title', 'Danh sách Snippet')
@section('content')
<div class="bm-admin-title">
    <h1>Danh sách Snippet</h1>
    <div class="bm-admin-title__toolbar">
        <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'create') }}">Thêm mới</a>
    </div>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY) }}" name="manage" method="POST">
        @csrf
        <input type="hidden" name="action" value="manage">
        {{ admin_table_list($data, [
            'no_items_text' => __('bm-hfcm::messages.no_items')
        ]) }}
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
