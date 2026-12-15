@extends('admin::layouts.admin_layout')
@section('title', __('media::media.Thư viện'))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('media::media.Thư viện') }}</h1>
</div>
<div class="bm-admin-content">
    <div id="media-box">
        <iframe src="{{ url('/bm-admin/') }}/filemanager/dialog.php?type=0&lang={{ admin_locale() }}" width="100%" height="600" frameborder="0">
        </iframe>
    </div>
</div>
@endsection