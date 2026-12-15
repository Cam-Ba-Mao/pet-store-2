@extends('admin::layouts.admin_layout')
@section('title', 'Phương thức thanh toán')
@section('content')
@php
    $columns = [
        'checkbox' => '<input type="checkbox" name="checkall" value="">',
        'sort_order' => 'Thứ tự',
        'code' => 'Code',
        'name' => 'Tên hiển thị',
        'description' => 'Mô tả',
        'enabled' => 'Bật / Tắt',
        'icon' => 'Icon',
        // 'settings' => 'Cài đặt',
        'created_at' => 'Ngày tạo',
        'action' => 'Hành động',
    ];
    $sortable_columns = [
        'code' => 'code',
        'name' => 'name',
        'description' => 'description',
        'created_at' => 'created_at',
    ];
    $order = request()->get('order', 'asc');
@endphp
<div class="bm-admin-title"> 
    <h1>Phương thức thanh toán</h1>
    <a class="bm-btn" href="{{ admin_url(TAXONOMY, 'create') }}">Thêm mới</a>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form action="{{ admin_url(TAXONOMY, 'index') }}" name="manage" method="post" accept-charset="utf-8">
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