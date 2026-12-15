@extends('admin::layouts.admin_layout')
@section('title', 'Thêm chuyển hướng URL')
@section('content')
<div class="bm-admin-title"> 
    <h1>Thêm Chuyển hướng URL</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url(TAXONOMY, 'redirects/store') }}">
        @csrf
        @include('bm-seo::redirect.form')
    </form>
</div>
@endsection
