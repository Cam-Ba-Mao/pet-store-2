@extends('admin::layouts.admin_layout')
@section('title', 'Sản phẩm')
@section('content')
<div class="bm-admin-title"> 
    <h1>Thêm sản phẩm</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    @include('woocommerce::_form')
</div>
@endsection
