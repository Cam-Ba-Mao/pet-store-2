@extends('admin::layouts.admin_layout')
@section('title', 'Sản phẩm')
@section('content')
<div class="bm-admin-title"> 
    <h1>Sửa sản phẩm</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    @include('woocommerce::_form')
</div>
@include('admin::components._lock', ['isLocked' => $isLocked, 'lockingUser' => $lockingUser, 'module_id' => $product->id])
@endsection