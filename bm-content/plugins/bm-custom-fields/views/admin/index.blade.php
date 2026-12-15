@extends('admin::layouts.admin_layout')
@section('title', 'Field Groups')
@section('content')
<div class="bm-admin-title">
    <h1>Field Groups</h1>
    <div class="bm-admin-title__toolbar">
        <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'create') }}">Thêm mới</a>
    </div>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY) }}" method="POST">
        @csrf
        <input type="hidden" name="action" value="manage">
        {{ admin_table_list($acfItems, [
            'no_items_text' => __('bm-custom-fields::messages.no_items')
        ]) }}
    </form>
    @foreach($acfItems as $item)
    <form id="delete-form-{{ $item->id }}" 
        action="{{ admin_url(TAXONOMY, 'delete', $item->id) }}" 
        method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>   
    @endforeach
</div>
@endsection
