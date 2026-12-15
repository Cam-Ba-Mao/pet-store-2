@extends('admin::layouts.admin_layout')
@section('title', 'Sửa chuyển hướng')
@section('content')
<div class="bm-admin-title"> 
    <h1>Sửa chuyển hướng</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url(TAXONOMY, 'redirects/update', $redirect->id) }}">
        @csrf
        @include('bm-seo::redirect.form', ['redirect' => $redirect])

    </form>
</div>
@endsection
